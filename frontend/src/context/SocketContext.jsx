import React, { createContext, useContext, useEffect, useState, useRef } from 'react';
import { useAuth } from './AuthContext';

const SocketContext = createContext();

export const useSocket = () => useContext(SocketContext);

export const SocketProvider = ({ children }) => {
  const [onlineUsers, setOnlineUsers] = useState([]);
  const [messages, setMessages] = useState([]);
  const [typingUsers, setTypingUsers] = useState({});
  const ws = useRef(null);
  const { user } = useAuth();

  useEffect(() => {
    if (user) {
      connectWebSocket();
    }

    return () => {
      if (ws.current) {
        ws.current.close();
      }
    };
  }, [user]);

  const connectWebSocket = () => {
    ws.current = new WebSocket(import.meta.env.VITE_WS_URL);

    ws.current.onopen = () => {
      console.log('WebSocket connecté');
      sendMessage({
        type: 'auth',
        userId: user.id
      });
    };

    ws.current.onmessage = (event) => {
      const data = JSON.parse(event.data);
      handleWebSocketMessage(data);
    };

    ws.current.onclose = () => {
      console.log('WebSocket déconnecté');
      setTimeout(connectWebSocket, 3000);
    };
  };

  const handleWebSocketMessage = (data) => {
    switch (data.type) {
      case 'online_users':
        setOnlineUsers(data.users);
        break;

      case 'new_message':
        setMessages(prev => [...prev, data.message]);
        break;

      case 'message_sent':
        break;

      case 'typing':
        setTypingUsers(prev => ({
          ...prev,
          [data.sender_id]: data.is_typing
        }));
        break;

      case 'user_status':
        setOnlineUsers(prev => {
          if (data.is_online) {
            return [...prev, data.user_id];
          } else {
            return prev.filter(id => id !== data.user_id);
          }
        });
        break;

      case 'messages_read':
        setMessages(prev =>
          prev.map(msg =>
            msg.sender_id === data.by_user_id
              ? { ...msg, is_read: 1 }
              : msg
          )
        );
        break;

      default:
        console.log('Message non géré:', data);
    }
  };

  const sendMessage = (data) => {
    if (ws.current && ws.current.readyState === WebSocket.OPEN) {
      ws.current.send(JSON.stringify(data));
    }
  };

  const sendChatMessage = (receiverId, content, messageId) => {
    sendMessage({
      type: 'message',
      sender_id: user.id,
      receiver_id: receiverId,
      content,
      messageId
    });
  };

  const sendTypingStatus = (receiverId, isTyping) => {
    sendMessage({
      type: 'typing',
      sender_id: user.id,
      receiver_id: receiverId,
      is_typing: isTyping
    });
  };

  const markMessagesAsRead = (senderId) => {
    sendMessage({
      type: 'read',
      sender_id: senderId,
      receiver_id: user.id
    });
  };

  const value = {
    onlineUsers,
    messages,
    typingUsers,
    sendChatMessage,
    sendTypingStatus,
    markMessagesAsRead,
    setMessages
  };

  return (
    <SocketContext.Provider value={value}>
      {children}
    </SocketContext.Provider>
  );
};