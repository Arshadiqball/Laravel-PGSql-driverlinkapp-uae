const express = require('express');
const http = require('http');
const { Server } = require('socket.io');
const pool = require('./db');
require('dotenv').config();

const StoryModel = require('./models/story.model');

const app = express();
const server = http.createServer(app);

// Socket.IO server with CORS configuration
const io = new Server(server, {
  cors: {
    origin: '*',
    methods: ['GET', 'POST'],
  },
});

// Middleware
app.use(express.json());

// Basic health check endpoint
app.get('/health', (req, res) => {
  res.json({ 
    status: 'OK', 
    message: 'DriveLink Socket Server is running',
    timestamp: new Date().toISOString()
  });
});

// Socket.IO connection handler
io.on('connection', (socket) => {
  console.log(`✓ User connected: ${socket.id}`);

  /**
   * User ping to update last activity
   */
  socket.on('user_ping', async (data) => {
    try {
      const { user_id } = data;

      if (!user_id) {
        return socket.emit('error', { message: 'User ID missing in ping' });
      }

      await StoryModel.updateLastPing(user_id);
      socket.emit('ping_updated', { success: true });
    } catch (err) {
      console.error('Ping update error:', err.message);
      socket.emit('error', { message: 'Failed to update ping' });
    }
  });

  /**
   * Authenticate user with token
   */
  socket.on('authenticate', async (data) => {
    try {
      const { token } = data;

      if (!token) {
        return socket.emit('auth_response', {
          status: 0,
          message: 'Token is required'
        });
      }

      const user = await StoryModel.getUserByToken(token);

      if (!user) {
        return socket.emit('auth_response', {
          status: 0,
          message: 'Invalid token'
        });
      }

      // Store user data in socket
      socket.userData = user;

      socket.emit('auth_response', {
        status: 1,
        message: 'Authentication successful',
        user: {
          id: String(user.id),
          name: user.name,
          email: user.email
        }
      });

    } catch (err) {
      console.error('Authentication error:', err.message);
      socket.emit('auth_response', {
        status: 0,
        message: 'Authentication failed'
      });
    }
  });

  // Load story socket handlers
  require('./sockets/story')(socket, io);

  // Load nearby users socket handlers
  require('./sockets/nearbyUsers')(socket, io);

  /**
   * Disconnect handler
   */
  socket.on('disconnect', () => {
    console.log(`✗ User disconnected: ${socket.id}`);
  });

  /**
   * Error handler
   */
  socket.on('error', (error) => {
    console.error(`Socket error for ${socket.id}:`, error);
  });
});

// Error handling for the server
server.on('error', (error) => {
  console.error('Server error:', error);
});

// Graceful shutdown
process.on('SIGTERM', () => {
  console.log('SIGTERM signal received: closing HTTP server');
  server.close(() => {
    console.log('HTTP server closed');
    pool.end();
    process.exit(0);
  });
});

process.on('SIGINT', () => {
  console.log('SIGINT signal received: closing HTTP server');
  server.close(() => {
    console.log('HTTP server closed');
    pool.end();
    process.exit(0);
  });
});

// Start server
const PORT = process.env.SOCKET_PORT || 4005;
const HOST = process.env.SOCKET_HOST || '0.0.0.0';

server.listen(PORT, HOST, () => {
  console.log('═══════════════════════════════════════════');
  console.log('  DriveLink Socket.IO Server');
  console.log('═══════════════════════════════════════════');
  console.log(`  ✓ Server running on ${HOST}:${PORT}`);
  console.log(`  ✓ Environment: ${process.env.NODE_ENV || 'development'}`);
  console.log(`  ✓ Database: ${process.env.DB_DATABASE || 'drivelink'}`);
  console.log('═══════════════════════════════════════════');
  console.log('  Available Events:');
  console.log('    → user_ping');
  console.log('    → authenticate');
  console.log('    → get_stories');
  console.log('    → get_story_details');
  console.log('    → like_story');
  console.log('    → unlike_story');
  console.log('    → update_user_location');
  console.log('═══════════════════════════════════════════\n');
});
