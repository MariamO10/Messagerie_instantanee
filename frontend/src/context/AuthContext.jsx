import React, { createContext, useState, useContext, useEffect } from 'react';
import { authAPI } from '../services/api';

const AuthContext = createContext();

export const useAuth = () => useContext(AuthContext);

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);
  const [token, setToken] = useState(localStorage.getItem('token'));

  useEffect(() => {
    console.log('AuthProvider - useEffect, token:', token);
    if (token) {
      const userData = localStorage.getItem('user');
      console.log('AuthProvider - userData du localStorage:', userData);
      if (userData) {
        try {
          setUser(JSON.parse(userData));
        } catch (e) {
          console.error('Erreur parsing userData:', e);
        }
      }
    }
    setLoading(false);
  }, [token]);

  const login = async (email, password) => {
    console.log('Tentative de login avec:', { email, password });
    try {
      const response = await authAPI.login({ email, password });
      console.log('Réponse login complète:', response);
      console.log('Données login:', response.data);
      
      if (response.data && response.data.success === true) {
        const { token, user } = response.data;
        console.log('Login réussi, token:', token, 'user:', user);
        
        localStorage.setItem('token', token);
        localStorage.setItem('user', JSON.stringify(user));
        setToken(token);
        setUser(user);
        return { success: true };
      } else {
        console.log('Login: success = false dans la réponse');
        return { 
          success: false, 
          error: response.data?.message || 'Erreur inconnue' 
        };
      }
    } catch (error) {
      console.error('Erreur catch login:', error);
      console.error('Réponse d\'erreur login:', error.response);
      console.error('Données d\'erreur:', error.response?.data);
      return { 
        success: false, 
        error: error.response?.data?.message || 'Erreur de connexion au serveur' 
      };
    }
  };

  const register = async (username, email, password) => {
    console.log('Tentative d\'inscription avec:', { username, email, password });
    try {
      const response = await authAPI.register({ username, email, password });
      console.log('Réponse register complète:', response);
      console.log('Données register:', response.data);
      
      if (response.data && response.data.success === true) {
        const { token, user } = response.data;
        console.log('Inscription réussie, token:', token, 'user:', user);
        
        localStorage.setItem('token', token);
        localStorage.setItem('user', JSON.stringify(user));
        setToken(token);
        setUser(user);
        return { success: true };
      } else {
        console.log('Register: success = false dans la réponse');
        return { 
          success: false, 
          error: response.data?.message || 'Erreur inconnue' 
        };
      }
    } catch (error) {
      console.error('Erreur catch register:', error);
      console.error('Réponse d\'erreur register:', error.response);
      console.error('Données d\'erreur:', error.response?.data);
      console.error('Status:', error.response?.status);
      console.error('Headers:', error.response?.headers);
      
      return { 
        success: false, 
        error: error.response?.data?.message || 'Erreur de connexion au serveur' 
      };
    }
  };

  const logout = async () => {
    console.log('Déconnexion');
    try {
      await authAPI.logout();
    } catch (error) {
      console.error('Erreur lors de la déconnexion:', error);
    } finally {
      localStorage.removeItem('token');
      localStorage.removeItem('user');
      setToken(null);
      setUser(null);
    }
  };

  const value = {
    user,
    login,
    register,
    logout,
    loading,
    isAuthenticated: !!user
  };

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  );
};