import React, { useState, useEffect, useRef } from 'react';
import { useAuth } from '../context/AuthContext';
import { useSocket } from '../context/SocketContext';
import { messagesAPI } from '../services/api';
import './Chat.css';

const Chat = () => {
  const [contacts, setContacts] = useState([]);
  const [selectedContact, setSelectedContact] = useState(null);
  const [messages, setMessages] = useState([]);
  const [newMessage, setNewMessage] = useState('');
  const [isTyping, setIsTyping] = useState(false);
  const messagesEndRef = useRef(null);
  const typingTimeoutRef = useRef(null);
  
  const { user, logout } = useAuth();
  const { onlineUsers, typingUsers, sendChatMessage, sendTypingStatus, markMessagesAsRead } = useSocket();

  useEffect(() => {
    fetchContacts();
  }, []);

  useEffect(() => {
    if (selectedContact) {
      fetchMessages(selectedContact.id);
    }
  }, [selectedContact]);

  useEffect(() => {
    scrollToBottom();
  }, [messages]);

  const fetchContacts = async () => {
    try {
      const response = await messagesAPI.getUsers();
      if (response.data.success) {
        setContacts(response.data.users);
      }
    } catch (error) {
      console.error('Erreur lors du chargement des contacts:', error);
    }
  };

  const fetchMessages = async (contactId) => {
    try {
      const response = await messagesAPI.getMessages(contactId);
      if (response.data.success) {
        setMessages(response.data.messages);
        markMessagesAsRead(contactId);
      }
    } catch (error) {
      console.error('Erreur lors du chargement des messages:', error);
    }
  };

  const handleContactSelect = (contact) => {
    setSelectedContact(contact);
  };

  const handleSendMessage = async (e) => {
    e.preventDefault();
    if (!newMessage.trim() || !selectedContact) return;

    const tempId = Date.now();
    const messageData = {
      receiver_id: selectedContact.id,
      content: newMessage,
      type: 'text'
    };

    try {
      const response = await messagesAPI.sendMessage(messageData);
      if (response.data.success) {
        sendChatMessage(selectedContact.id, newMessage, response.data.message.id);
        setMessages(prev => [...prev, response.data.message]);
        setNewMessage('');
      }
    } catch (error) {
      console.error('Erreur lors de l\'envoi:', error);
    }
  };

  const handleTyping = () => {
    if (!selectedContact) return;

    if (!isTyping) {
      setIsTyping(true);
      sendTypingStatus(selectedContact.id, true);
    }

    clearTimeout(typingTimeoutRef.current);
    typingTimeoutRef.current = setTimeout(() => {
      setIsTyping(false);
      sendTypingStatus(selectedContact.id, false);
    }, 2000);
  };

  const scrollToBottom = () => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  };

  const formatTime = (date) => {
    return new Date(date).toLocaleTimeString('fr-FR', {
      hour: '2-digit',
      minute: '2-digit'
    });
  };

  const formatDate = (date) => {
    const messageDate = new Date(date);
    const today = new Date();
    
    if (messageDate.toDateString() === today.toDateString()) {
      return "Aujourd'hui";
    }
    return messageDate.toLocaleDateString('fr-FR');
  };

  const groupMessagesByDate = () => {
    const groups = {};
    messages.forEach(message => {
      const date = formatDate(message.created_at);
      if (!groups[date]) {
        groups[date] = [];
      }
      groups[date].push(message);
    });
    return groups;
  };

  return (
    <div className="chat-container">
      {/* Sidebar des contacts */}
      <div className="contacts-sidebar">
        <div className="sidebar-header">
          <h2>Messages</h2>
          <button onClick={logout} className="logout-btn">
            Déconnexion
          </button>
        </div>
        
        <div className="user-profile">
          <div className="avatar">
            {user?.username?.charAt(0).toUpperCase()}
          </div>
          <div className="user-info">
            <span className="username">{user?.username}</span>
            <span className="status online">En ligne</span>
          </div>
        </div>

        <div className="contacts-list">
          {contacts.map(contact => (
            <div
              key={contact.id}
              className={`contact-item ${selectedContact?.id === contact.id ? 'active' : ''}`}
              onClick={() => handleContactSelect(contact)}
            >
              <div className="contact-avatar">
                {contact.username.charAt(0).toUpperCase()}
              </div>
              <div className="contact-info">
                <div className="contact-name">{contact.username}</div>
                <div className="contact-status">
                  {onlineUsers.includes(contact.id) ? (
                    <span className="online">En ligne</span>
                  ) : (
                    <span className="offline">
                      Dernière connexion: {new Date(contact.last_seen).toLocaleDateString()}
                    </span>
                  )}
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* Zone de chat */}
      <div className="chat-area">
        {selectedContact ? (
          <>
            {/* En-tête du chat */}
            <div className="chat-header">
              <div className="chat-contact-info">
                <div className="chat-avatar">
                  {selectedContact.username.charAt(0).toUpperCase()}
                </div>
                <div className="chat-contact-details">
                  <h3>{selectedContact.username}</h3>
                  {typingUsers[selectedContact.id] && (
                    <span className="typing-indicator">
                      {selectedContact.username} est en train d'écrire...
                    </span>
                  )}
                </div>
              </div>
            </div>

            {/* Messages */}
            <div className="messages-container">
              {Object.entries(groupMessagesByDate()).map(([date, dateMessages]) => (
                <div key={date} className="message-group">
                  <div className="date-separator">
                    <span>{date}</span>
                  </div>
                  {dateMessages.map((message) => (
                    <div
                      key={message.id}
                      className={`message ${message.sender_id === user.id ? 'sent' : 'received'}`}
                    >
                      <div className="message-content">
                        <p>{message.content}</p>
                        <span className="message-time">
                          {formatTime(message.created_at)}
                          {message.sender_id === user.id && (
                            <span className="message-status">
                              {message.is_read ? ' ✓✓' : ' ✓'}
                            </span>
                          )}
                        </span>
                      </div>
                    </div>
                  ))}
                </div>
              ))}
              <div ref={messagesEndRef} />
            </div>

            {/* Zone de saisie */}
            <form onSubmit={handleSendMessage} className="message-input-container">
              <input
                type="text"
                value={newMessage}
                onChange={(e) => setNewMessage(e.target.value)}
                onKeyUp={handleTyping}
                placeholder="Écrivez votre message..."
                className="message-input"
              />
              <button type="submit" className="send-button">
                Envoyer
              </button>
            </form>
          </>
        ) : (
          <div className="no-chat-selected">
            <p>Sélectionnez un contact pour commencer à discuter</p>
          </div>
        )}
      </div>
    </div>
  );
};

export default Chat;