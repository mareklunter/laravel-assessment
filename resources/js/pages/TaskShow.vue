<template>
    <div>
        <!-- Real-time notification toast -->
        <Transition
            enter-active-class="transition ease-out duration-300"
            enter-from-class="opacity-0 translate-y-4"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-4"
        >
            <div
                v-if="notification"
                class="fixed bottom-6 right-6 z-50 flex items-center gap-3 bg-gray-900 text-white text-sm px-4 py-3 rounded-xl shadow-xl max-w-sm"
            >
                <span class="text-lg">💬</span>
                <span>{{ notification }}</span>
            </div>
        </Transition>

        <!-- Loading -->
        <div v-if="loading" class="flex justify-center py-16">
            <span class="text-gray-400 text-sm">Loading task…</span>
        </div>

        <!-- Not found -->
        <div v-else-if="!task" class="text-center py-16">
            <p class="text-gray-500 font-medium">Task not found.</p>
            <router-link
                to="/"
                class="mt-4 inline-block text-primary-600 hover:text-primary-800 text-sm font-medium"
            >
                Back to tasks
            </router-link>
        </div>

        <!-- Task detail -->
        <div v-else>
            <!-- Breadcrumb -->
            <div class="flex items-center space-x-2 text-sm text-gray-500 mb-4">
                <router-link
                    to="/"
                    class="hover:text-primary-600 transition-colors"
                    >Tasks</router-link
                >
                <span>/</span>
                <span class="text-gray-700 font-medium truncate max-w-xs">{{
                    task.name
                }}</span>
            </div>

            <!-- Header -->
            <div class="flex items-start justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        {{ task.name }}
                    </h1>
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="statusClass(task.status)"
                        >
                            {{ statusLabel(task.status) }}
                        </span>
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="priorityClass(task.priority)"
                        >
                            {{ task.priority }}
                        </span>
                        <span
                            v-if="task.due_date"
                            class="text-sm text-gray-500"
                        >
                            Due {{ formatDate(task.due_date) }}
                        </span>
                    </div>
                </div>
                <div class="flex items-center space-x-3 flex-shrink-0">
                    <router-link
                        :to="`/tasks/${task.id}/edit`"
                        class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors"
                    >
                        Edit
                    </router-link>
                    <button
                        @click="deleteTask"
                        class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700 transition-colors"
                    >
                        Delete
                    </button>
                </div>
            </div>

            <!-- Details card -->
            <div
                class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4"
            >
                <div>
                    <h2
                        class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-2"
                    >
                        Description
                    </h2>
                    <p
                        v-if="task.description"
                        class="text-gray-700 whitespace-pre-wrap text-sm leading-relaxed"
                    >
                        {{ task.description }}
                    </p>
                    <p v-else class="text-gray-400 text-sm italic">
                        No description provided.
                    </p>
                </div>

                <div
                    class="border-t border-gray-100 pt-4 grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm"
                >
                    <div>
                        <span class="text-gray-500 font-medium">Created</span>
                        <p class="text-gray-800 mt-1">
                            {{ formatDate(task.created_at) }}
                        </p>
                    </div>
                    <div>
                        <span class="text-gray-500 font-medium"
                            >Last updated</span
                        >
                        <p class="text-gray-800 mt-1">
                            {{ formatDate(task.updated_at) }}
                        </p>
                    </div>
                    <div v-if="task.due_date">
                        <span class="text-gray-500 font-medium">Due date</span>
                        <p
                            class="text-gray-800 mt-1"
                            :class="
                                isOverdue ? 'text-red-600 font-semibold' : ''
                            "
                        >
                            {{ formatDate(task.due_date) }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Activity Log -->
            <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Activity</h2>

                <div v-if="activityLoading" class="text-sm text-gray-400 italic">
                    Loading activity…
                </div>

                <div v-else-if="activityLog.length === 0" class="text-sm text-gray-400 italic">
                    No activity recorded yet.
                </div>

                <ol v-else class="relative border-l border-gray-200 ml-3 space-y-6">
                    <li v-for="entry in activityLog" :key="entry.id" class="ml-6">
                        <span
                            class="absolute -left-3 flex h-6 w-6 items-center justify-center rounded-full ring-4 ring-white"
                            :class="activityDotClass(entry.event)"
                        >
                            <span class="text-xs">{{ activityIcon(entry.event) }}</span>
                        </span>
                        <div class="flex flex-col">
                            <p class="text-sm text-gray-800">
                                <span class="font-medium">{{ entry.causer?.name ?? 'System' }}</span>
                                {{ activityLabel(entry) }}
                            </p>
                            <template v-if="entry.event === 'updated' && entry.properties?.attributes">
                                <ul class="mt-1 space-y-0.5">
                                    <li
                                        v-for="(val, key) in entry.properties.attributes"
                                        :key="key"
                                        class="text-xs text-gray-500"
                                    >
                                        <span class="font-medium text-gray-600">{{ formatFieldName(key) }}</span>
                                        changed
                                        <span v-if="entry.properties.old?.[key] !== undefined">
                                            from <span class="font-medium">{{ formatFieldValue(key, entry.properties.old[key]) }}</span>
                                        </span>
                                        to <span class="font-medium">{{ formatFieldValue(key, val) }}</span>
                                    </li>
                                </ul>
                            </template>
                            <template v-else-if="entry.event === 'comment_added' && entry.properties?.message">
                                <p class="mt-1 text-xs text-gray-500 italic truncate max-w-sm">"{{ entry.properties.message }}"</p>
                            </template>
                            <time class="mt-1 text-xs text-gray-400">{{ formatDateTime(entry.created_at) }}</time>
                        </div>
                    </li>
                </ol>
            </div>

            <!-- Comments -->
            <div
                class="mt-6 bg-white rounded-xl shadow-sm border border-gray-200 p-6"
            >
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    Comments
                </h2>

                <!-- Comment list -->
                <div
                    v-if="commentsLoading"
                    class="text-sm text-gray-400 italic"
                >
                    Loading comments…
                </div>

                <div
                    v-else-if="comments.length === 0"
                    class="text-sm text-gray-400 italic"
                >
                    No comments yet. Be the first to leave one.
                </div>

                <ul v-else class="space-y-4 mb-6">
                    <li
                        v-for="comment in comments"
                        :key="comment.id"
                        class="flex gap-3"
                    >
                        <div
                            class="flex-shrink-0 w-8 h-8 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center text-sm font-semibold"
                        >
                            {{ comment.user.name.charAt(0).toUpperCase() }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-baseline gap-2">
                                <span
                                    class="text-sm font-semibold text-gray-800"
                                    >{{ comment.user.name }}</span
                                >
                                <span class="text-xs text-gray-400">{{
                                    formatDateTime(comment.created_at)
                                }}</span>
                            </div>
                            <p
                                class="mt-1 text-sm text-gray-700 whitespace-pre-wrap break-words"
                            >
                                {{ comment.message }}
                            </p>
                        </div>
                        <button
                            v-if="comment.user.id === currentUser?.id"
                            @click="deleteComment(comment.id)"
                            class="flex-shrink-0 text-gray-300 hover:text-red-500 transition-colors text-xs mt-0.5"
                            title="Delete comment"
                        >
                            ✕
                        </button>
                    </li>
                </ul>

                <!-- New comment form -->
                <form
                    @submit.prevent="addComment"
                    class="mt-4 flex flex-col gap-2"
                >
                    <textarea
                        v-model="newMessage"
                        rows="3"
                        placeholder="Write a comment…"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent resize-none"
                        :disabled="submitting"
                    />
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs text-gray-400"
                            >{{ newMessage.length }} / 1000</span
                        >
                        <button
                            type="submit"
                            :disabled="submitting || !newMessage.trim()"
                            class="px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-md transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            {{ submitting ? "Posting…" : "Post comment" }}
                        </button>
                    </div>
                    <p v-if="commentError" class="text-xs text-red-500">
                        {{ commentError }}
                    </p>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import api from "../composables/useApi.js";
import echo from "../echo.js";

const route = useRoute();
const router = useRouter();

const task = ref(null);
const loading = ref(true);

const currentUser = JSON.parse(localStorage.getItem("user") ?? "null");

const comments = ref([]);
const commentsLoading = ref(false);
const newMessage = ref("");
const submitting = ref(false);
const commentError = ref("");
const notification = ref(null);

const activityLog = ref([]);
const activityLoading = ref(false);

const fetchTask = async () => {
    loading.value = true;
    try {
        const response = await api.get(`/tasks/${route.params.id}`);
        task.value = response.data;
    } catch (err) {
        console.error("Failed to fetch task:", err);
        task.value = null;
    } finally {
        loading.value = false;
    }
};

const fetchActivityLog = async () => {
    activityLoading.value = true;
    try {
        const response = await api.get(`/tasks/${route.params.id}/activity`);
        activityLog.value = response.data;
    } catch (err) {
        console.error("Failed to fetch activity log:", err);
    } finally {
        activityLoading.value = false;
    }
};

const fetchComments = async () => {
    commentsLoading.value = true;
    try {
        const response = await api.get(`/tasks/${route.params.id}/comments`);
        comments.value = response.data;
    } catch (err) {
        console.error("Failed to fetch comments:", err);
    } finally {
        commentsLoading.value = false;
    }
};

const addComment = async () => {
    if (!newMessage.value.trim()) return;
    submitting.value = true;
    commentError.value = "";
    try {
        const response = await api.post(`/tasks/${route.params.id}/comments`, {
            message: newMessage.value.trim(),
        });
        comments.value.unshift(response.data);
        newMessage.value = "";
        fetchActivityLog();
    } catch (err) {
        commentError.value =
            err.response?.data?.message ?? "Failed to post comment.";
    } finally {
        submitting.value = false;
    }
};

const deleteComment = async (commentId) => {
    if (!confirm("Delete this comment?")) return;
    try {
        await api.delete(`/tasks/${route.params.id}/comments/${commentId}`);
        comments.value = comments.value.filter((c) => c.id !== commentId);
    } catch (err) {
        console.error("Failed to delete comment:", err);
    }
};

const deleteTask = async () => {
    if (!confirm("Delete this task? This cannot be undone.")) return;
    try {
        await api.delete(`/tasks/${route.params.id}`);
        router.push({ name: "TaskList" });
    } catch (err) {
        console.error("Failed to delete task:", err);
    }
};

const isOverdue = computed(() => {
    if (!task.value?.due_date || task.value.status === "done") return false;
    return new Date(task.value.due_date) < new Date();
});

const statusClass = (status) => {
    const map = {
        todo: "bg-gray-100 text-gray-700",
        in_progress: "bg-yellow-100 text-yellow-800",
        done: "bg-green-100 text-green-800",
    };
    return map[status] ?? "bg-gray-100 text-gray-700";
};

const statusLabel = (status) => {
    const map = { todo: "To Do", in_progress: "In Progress", done: "Done" };
    return map[status] ?? status;
};

const priorityClass = (priority) => {
    const map = {
        low: "bg-blue-100 text-blue-800",
        medium: "bg-orange-100 text-orange-800",
        high: "bg-red-100 text-red-800",
    };
    return map[priority] ?? "bg-gray-100 text-gray-700";
};

const formatDate = (dateStr) => {
    if (!dateStr) return "";
    return new Date(dateStr).toLocaleDateString(undefined, {
        year: "numeric",
        month: "short",
        day: "numeric",
    });
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return "";
    return new Date(dateStr).toLocaleString(undefined, {
        year: "numeric",
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};

const activityDotClass = (event) => {
    const map = {
        created: 'bg-green-100',
        updated: 'bg-blue-100',
        deleted: 'bg-red-100',
        comment_added: 'bg-purple-100',
    };
    return map[event] ?? 'bg-gray-100';
};

const activityIcon = (event) => {
    const map = {
        created: '✦',
        updated: '✎',
        deleted: '✕',
        comment_added: '💬',
    };
    return map[event] ?? '•';
};

const activityLabel = (entry) => {
    const map = {
        created: 'created this task',
        updated: 'updated this task',
        deleted: 'deleted this task',
        comment_added: 'added a comment',
    };
    return map[entry.event] ?? entry.description;
};

const fieldNameMap = {
    name: 'Name',
    description: 'Description',
    status: 'Status',
    priority: 'Priority',
    due_date: 'Due date',
};

const formatFieldName = (key) => fieldNameMap[key] ?? key;

const formatFieldValue = (key, val) => {
    if (val === null || val === undefined || val === '') return '(empty)';
    if (key === 'status') {
        const map = { todo: 'To Do', in_progress: 'In Progress', done: 'Done' };
        return map[val] ?? val;
    }
    if (key === 'due_date') return formatDate(val);
    return val;
};

let notificationTimer = null;

const subscribeToComments = () => {
    echo.channel(`task.${route.params.id}`).listen("CommentPosted", (data) => {
        if (data.user.id === currentUser?.id) return;

        comments.value.unshift(data);

        clearTimeout(notificationTimer);
        notification.value = `${data.user.name} commented on "${data.task_name}"`;
        notificationTimer = setTimeout(() => {
            notification.value = null;
        }, 4000);
    });
};

onMounted(() => {
    fetchTask();
    fetchComments();
    fetchActivityLog();
    subscribeToComments();
});

onUnmounted(() => {
    echo.leaveChannel(`task.${route.params.id}`);
    clearTimeout(notificationTimer);
});
</script>
