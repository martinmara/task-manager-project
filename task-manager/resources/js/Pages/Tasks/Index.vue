<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    tasks: Array,
    projects: Array,
    teams: Array,
    isAdmin: Boolean,
    user: Object
})

const searchTerm = ref('')
const statusFilter = ref('all')
const projectFilter = ref('all')
const assigneeFilter = ref('all')
const dueFilter = ref('all')

const assignees = computed(() => {
    const uniqueUsers = new Map()
    for (const task of props.tasks ?? []) {
        if (task.user) uniqueUsers.set(task.user.id, task.user)
    }
    return [...uniqueUsers.values()].sort((a, b) => a.name.localeCompare(b.name))
})

const now = new Date()
const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
const filteredTasks = computed(() => {
    const query = searchTerm.value.trim().toLowerCase()

    return (props.tasks ?? []).filter(task => {
        const dueDate = task.due_date ? String(task.due_date).slice(0, 10) : ''
        const matchesSearch = !query || [
            task.title,
            task.description,
            task.project?.name,
            task.user?.name,
        ].some(value => String(value ?? '').toLowerCase().includes(query))
        const matchesStatus = statusFilter.value === 'all' || task.status === statusFilter.value
        const matchesProject = projectFilter.value === 'all' || String(task.project_id) === projectFilter.value
        const matchesAssignee = assigneeFilter.value === 'all' || String(task.user_id) === assigneeFilter.value
        const matchesDue = dueFilter.value === 'all'
            || (dueFilter.value === 'overdue' && dueDate && dueDate < today && task.status !== 'done')
            || (dueFilter.value === 'upcoming' && dueDate && dueDate >= today && task.status !== 'done')
            || (dueFilter.value === 'none' && !dueDate)

        return matchesSearch && matchesStatus && matchesProject && matchesAssignee && matchesDue
    })
})

const form = ref({
    title: '',
    description: '',
    project_id: '',
    user_id: '',
    due_date: '',
    comments: ''
})

const filteredUsers = computed(() => {
    const project = (props.projects ?? []).find(p => String(p.id) === String(form.value.project_id))
    const users = [...(project?.team?.members ?? []), ...(project?.team?.owner ? [project.team.owner] : [])]
    return [...new Map(users.map(user => [user.id, user])).values()]
})

// Track which comment textarea is open
const openCommentTaskId = ref(null)
const commentInput = ref('')

function showCommentBox(taskId, currentComment) {
    openCommentTaskId.value = taskId
    commentInput.value = currentComment || ''
}

function submitComment(taskId) {
    router.put(`/tasks/${taskId}/comment`, { comments: commentInput.value }, {
        onSuccess: () => {
            openCommentTaskId.value = null
            commentInput.value = ''
        }
    })
}

function submit() {
    router.post('/tasks', form.value, {
        onSuccess: () => {
            form.value.title = ''
            form.value.description = ''
            form.value.project_id = ''
            form.value.user_id = ''
            form.value.due_date = ''
            form.value.comments = ''
        }
    })
}

function deleteTask(id) {
    if (confirm('Are you sure you want to delete this task?')) {
        router.delete(`/tasks/${id}`)
    }
}

function completeTask(id) {
    router.put(`/tasks/${id}/complete`)
}
</script>

<template>
    <AuthenticatedLayout  :user="user" :tasks="tasks" :teams="teams" :projects="projects">
        <div class="space-y-6 text-white">
            <div class="bg-gray-800 p-6 rounded-xl shadow border border-white/10">
                <h1 class="text-3xl font-bold mb-6">Tasks</h1>

                <div v-if="isAdmin" class="bg-gray-900 p-6 rounded-lg border border-white/10 mb-8">
                    <h2 class="text-xl font-semibold mb-4">Add Task</h2>
                    <div class="space-y-4">
                        <input v-model="form.title" placeholder="Task Title"
                            class="w-full px-4 py-2 bg-gray-800 border border-white/20 rounded text-white placeholder-gray-400 focus:outline-none focus:ring focus:border-yellow-400" />
                        <textarea v-model="form.description" placeholder="Description"
                            class="w-full px-4 py-2 bg-gray-800 border border-white/20 rounded text-white placeholder-gray-400 focus:outline-none focus:ring focus:border-yellow-400"></textarea>
                        <label for="DUE Date">Due Date</label>
                            <input v-model="form.due_date" type="date" placeholder="Due Date"
                            class="w-full px-4 py-2 bg-gray-800 border border-white/20 rounded text-white focus:outline-none focus:ring focus:border-yellow-400" />
                        <select v-model="form.project_id"
                            class="w-full px-4 py-2 bg-gray-800 border border-white/20 rounded text-white focus:outline-none focus:ring focus:border-yellow-400">
                            <option disabled value="">Select Project</option>
                            <option v-for="project in projects" :key="project.id" :value="project.id">{{ project.name }}</option>
                        </select>
                        <select v-model="form.user_id" :disabled="!form.project_id"
                            class="w-full px-4 py-2 bg-gray-800 border border-white/20 rounded text-white focus:outline-none focus:ring focus:border-yellow-400">
                            <option disabled value="">Assign to User</option>
                            <option v-for="user in filteredUsers" :key="user.id" :value="user.id">{{ user.name }}</option>
                        </select>
                       
                        <button @click="submit"
                            class="bg-yellow-400 text-[#1e144f] px-4 py-2 rounded hover:bg-yellow-300 transition font-semibold">
                            Add Task
                        </button>
                    </div>
                </div>

                <div style="margin-bottom: 100px;">
                    <h2 class="text-2xl font-semibold mb-4">All Tasks</h2>
                    <div class="mb-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-3">
                        <input
                            v-model="searchTerm"
                            type="search"
                            placeholder="Search tasks, projects, or assignees"
                            aria-label="Search tasks"
                            class="w-full px-4 py-2 bg-gray-900 border border-white/20 rounded text-white placeholder-gray-400"
                        />
                        <select v-model="statusFilter" aria-label="Filter by status" class="w-full px-4 py-2 bg-gray-900 border border-white/20 rounded text-white">
                            <option value="all">All statuses</option>
                            <option value="todo">To do</option>
                            <option value="in_progress">In progress</option>
                            <option value="done">Completed</option>
                        </select>
                        <select v-model="projectFilter" aria-label="Filter by project" class="w-full px-4 py-2 bg-gray-900 border border-white/20 rounded text-white">
                            <option value="all">All projects</option>
                            <option v-for="project in projects" :key="project.id" :value="String(project.id)">{{ project.name }}</option>
                        </select>
                        <select v-model="assigneeFilter" aria-label="Filter by assignee" class="w-full px-4 py-2 bg-gray-900 border border-white/20 rounded text-white">
                            <option value="all">All assignees</option>
                            <option v-for="assignee in assignees" :key="assignee.id" :value="String(assignee.id)">{{ assignee.name }}</option>
                        </select>
                        <select v-model="dueFilter" aria-label="Filter by due date" class="w-full px-4 py-2 bg-gray-900 border border-white/20 rounded text-white">
                            <option value="all">Any due date</option>
                            <option value="overdue">Overdue</option>
                            <option value="upcoming">Due today or later</option>
                            <option value="none">No due date</option>
                        </select>
                    </div>

                    <ul v-if="filteredTasks.length" class="space-y-4">
                        <li v-for="task in filteredTasks" :key="task.id"
                            class="bg-gray-900 border border-white/10 rounded-lg p-4 flex justify-between items-start gap-4">
                            <div class="space-y-1">
                                <div class="text-lg font-semibold text-yellow-400">{{ task.title }}</div>
                                <div class="text-sm text-gray-300">
                                    Project: <span class="font-medium">{{ task.project?.name ?? 'Unknown' }}</span> |
                                    Assigned to: <span class="font-medium">{{ task.user?.name ?? 'Unassigned' }}</span>
                                </div>
                                <div class="text-xs text-gray-400">Due: {{ task.due_date ? String(task.due_date).slice(0, 10) : 'N/A' }}</div>
                                <p class="text-sm text-gray-200">{{ task.description }}</p>
                                <p v-if="task.comments" class="text-xs text-gray-400">Comments: {{ task.comments }}</p>
                                <span
                                    class="inline-block mt-2 px-2 py-0.5 text-white rounded text-xs"
                                    :class="task.status === 'done' ? 'bg-green-600' : task.status === 'in_progress' ? 'bg-blue-600' : 'bg-gray-600'"
                                >{{ task.status === 'done' ? 'Completed' : task.status === 'in_progress' ? 'In progress' : 'To do' }}</span>
                            </div>
                            <div class="flex flex-col gap-2 w-56">
                                <!-- Add Comment Button and Textarea for assigned user only -->
                                <div v-if="task.user_id === user.id && task.status !== 'done'">
                                    <button
                                        v-if="openCommentTaskId !== task.id"
                                        @click="showCommentBox(task.id, task.comments)"
                                        class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-xs mb-2"
                                    >
                                        Add Comment
                                    </button>
                                    <div v-else>
                                        <textarea
                                            v-model="commentInput"
                                            placeholder="Add your comment"
                                            class="w-full px-2 py-1 bg-gray-800 border border-white/20 rounded text-white placeholder-gray-400 focus:outline-none focus:ring focus:border-yellow-400 mb-2"
                                        ></textarea>
                                        <div class="flex gap-2">
                                            <button
                                                @click="submitComment(task.id)"
                                                class="bg-yellow-400 text-[#1e144f] px-3 py-1 rounded hover:bg-yellow-300 text-xs font-semibold"
                                            >
                                                Save
                                            </button>
                                            <button
                                                @click="openCommentTaskId = null"
                                                class="bg-gray-600 text-white px-3 py-1 rounded text-xs"
                                            >
                                                Cancel
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <button
                                    v-if="task.status !== 'done' && task.user_id === user.id"
                                    @click="completeTask(task.id)"
                                    class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-xs"
                                >
                                    Complete
                                </button>
                                <button v-if="isAdmin"
                                    @click="deleteTask(task.id)"
                                    class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-xs">
                                    Delete
                                </button>
                            </div>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-gray-400">No tasks match these filters.</p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
input::placeholder,
textarea::placeholder,
select::placeholder {
    color: #94a3b8;
}
</style>
