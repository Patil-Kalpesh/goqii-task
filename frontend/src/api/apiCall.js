import axiosClient from './axiosClient'

// ---- Auth ----
export const registerApi = (payload) => axiosClient.post('/auth/register', payload)

export const loginApi = (payload) => axiosClient.post('/auth/login', payload)

export const logoutApi = () => axiosClient.post('/auth/logout')

export const forgotPasswordApi = (payload) => axiosClient.post('/auth/forgot-password', payload)

export const resetPasswordApi = (payload) => axiosClient.post('/auth/reset-password', payload)

// ---- Tasks ----
export const getTasksApi = (params) => axiosClient.get('/tasks', { params })

export const createTaskApi = (payload) => axiosClient.post('/tasks', payload)

export const updateTaskApi = (id, payload) => axiosClient.put(`/tasks/${id}`, payload)

export const deleteTaskApi = (id) => axiosClient.delete(`/tasks/${id}`)

// ---- Users ----
export const getUsersApi = (params) => axiosClient.get('/users', { params })

// ---- AI ----
export const parseTaskApi = (payload) => axiosClient.post('/ai/parse-task', payload)
