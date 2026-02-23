import axios from 'axios';

const API_URL = import.meta.env.VITE_API_URL;

const api = axios.create({
  baseURL: API_URL,
  headers: {
    'Content-Type': 'application/json',
  },
});

// Intercepteur pour ajouter le token
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

export const authAPI = {
  register: (data) => api.post('/auth.php?action=register', data),
  login: (data) => api.post('/auth.php?action=login', data),
  logout: () => api.post('/auth.php?action=logout'),
};

export const messagesAPI = {
  getUsers: () => api.get('/messages.php?action=users'),
  getMessages: (userId) => api.get(`/messages.php?user_id=${userId}`),
  sendMessage: (data) => api.post('/messages.php?action=send', data),
  markAsRead: (userId) => api.put(`/messages.php?read=1&user_id=${userId}`),
  getUnreadCount: () => api.get('/messages.php?action=unread'),
};

export default api;