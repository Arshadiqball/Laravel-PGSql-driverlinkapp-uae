# DriveLink Socket Server

WebSocket server for real-time features including stories, likes, and live updates.

## Features

- ✅ Real-time story listing with pagination and search
- ✅ Story like/unlike functionality
- ✅ Live updates broadcast to all connected clients
- ✅ Optimized MySQL queries (no N+1 problems)
- ✅ User authentication with tokens
- ✅ User ping tracking for activity status

## Installation

1. Navigate to the socket directory:
```bash
cd public/socket
```

2. Install dependencies:
```bash
npm install
```

3. Create `.env` file from example:
```bash
cp .env.example .env
```

4. Update `.env` with your database credentials (should match Laravel .env):
```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=drivelink
DB_USERNAME=root
DB_PASSWORD=your_password
SOCKET_PORT=4005
```

## Running the Server

### Production
```bash
npm start
```

### Development (with auto-restart)
```bash
npm run dev
```

The server will run on `http://localhost:4005`

## Socket Events

### Client → Server

#### 1. `user_ping`
Update user's last activity timestamp.
```javascript
socket.emit('user_ping', {
  user_id: 123
});
```

#### 2. `authenticate`
Authenticate user with access token.
```javascript
socket.emit('authenticate', {
  token: 'user_access_token_here'
});
```

**Response:** `auth_response`
```javascript
{
  status: 1,
  message: 'Authentication successful',
  user: {
    id: '123',
    name: 'John Doe',
    email: 'john@example.com'
  }
}
```

#### 3. `get_stories`
Fetch stories with pagination and search.
```javascript
socket.emit('get_stories', {
  user_id: 123,
  search: '',
  page: 1,
  limit: 10
});
```

**Response:** `observeStories`
```javascript
{
  status: 1,
  message: 'Stories fetched successfully',
  storyCollection: [
    {
      id: '1',
      user_id: '5',
      title: 'My Adventure',
      caption: 'Amazing day!',
      description: 'Full story here...',
      image: 'https://example.com/image.jpg',
      status: '1',
      created_at: '2025-11-19 10:30:00',
      created_time: '2 hours ago',
      total_likes: '15',
      is_liked: '1',
      user: {
        id: '5',
        name: 'Jane Smith',
        email: 'jane@example.com'
      }
    }
  ],
  totalStoryCount: 50,
  currentPage: 1
}
```

#### 4. `get_story_details`
Get detailed information about a specific story.
```javascript
socket.emit('get_story_details', {
  user_id: 123,
  story_id: 45
});
```

**Response:** `story_details_response`
```javascript
{
  status: 1,
  message: 'Story details fetched successfully',
  data: {
    id: '45',
    title: 'My Story',
    caption: 'Great caption',
    // ... other story fields
    liked_users: [
      {
        id: '10',
        name: 'User One',
        email: 'user1@example.com'
      }
    ]
  }
}
```

#### 5. `like_story`
Like a story.
```javascript
socket.emit('like_story', {
  user_id: 123,
  story_id: 45
});
```

**Response:** `like_story_response`
```javascript
{
  status: 1,
  message: 'Story liked successfully',
  story_id: '45',
  total_likes: '16',
  is_liked: '1'
}
```

**Broadcast:** `story_liked` (sent to all other clients)
```javascript
{
  story_id: '45',
  total_likes: '16'
}
```

#### 6. `unlike_story`
Unlike a story.
```javascript
socket.emit('unlike_story', {
  user_id: 123,
  story_id: 45
});
```

**Response:** `unlike_story_response`
```javascript
{
  status: 1,
  message: 'Story unliked successfully',
  story_id: '45',
  total_likes: '15',
  is_liked: '0'
}
```

**Broadcast:** `story_unliked` (sent to all other clients)
```javascript
{
  story_id: '45',
  total_likes: '15'
}
```

### Server → Client Broadcasts

- `story_liked` - When any user likes a story
- `story_unliked` - When any user unlikes a story
- `ping_updated` - Confirmation of ping update
- `error` - Error messages

## Client Implementation Example

```javascript
import io from 'socket.io-client';

const socket = io('http://localhost:4005');

// Connection event
socket.on('connect', () => {
  console.log('Connected to socket server');
  
  // Authenticate
  socket.emit('authenticate', {
    token: localStorage.getItem('access_token')
  });
});

// Listen for authentication response
socket.on('auth_response', (data) => {
  if (data.status === 1) {
    console.log('Authenticated:', data.user);
    
    // Get stories
    socket.emit('get_stories', {
      user_id: data.user.id,
      search: '',
      page: 1,
      limit: 10
    });
  }
});

// Listen for stories
socket.on('observeStories', (data) => {
  console.log('Stories:', data.storyCollection);
  console.log('Total:', data.totalStoryCount);
});

// Like a story
function likeStory(storyId, userId) {
  socket.emit('like_story', {
    user_id: userId,
    story_id: storyId
  });
}

// Listen for like response
socket.on('like_story_response', (data) => {
  console.log('Like response:', data);
});

// Listen for broadcast updates
socket.on('story_liked', (data) => {
  console.log('Story was liked by someone:', data);
  // Update UI with new like count
});

// Send periodic ping
setInterval(() => {
  socket.emit('user_ping', {
    user_id: currentUserId
  });
}, 30000); // Every 30 seconds
```

## React/React Native Example

```javascript
import { useEffect, useState } from 'react';
import io from 'socket.io-client';

function useStories(userId, token) {
  const [socket, setSocket] = useState(null);
  const [stories, setStories] = useState([]);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    const newSocket = io('http://localhost:4005');
    
    newSocket.on('connect', () => {
      newSocket.emit('authenticate', { token });
    });

    newSocket.on('auth_response', (data) => {
      if (data.status === 1) {
        fetchStories(newSocket, userId);
      }
    });

    newSocket.on('observeStories', (data) => {
      if (data.status === 1) {
        setStories(data.storyCollection);
        setLoading(false);
      }
    });

    // Real-time updates
    newSocket.on('story_liked', (data) => {
      setStories(prev => prev.map(story => 
        story.id === data.story_id 
          ? { ...story, total_likes: data.total_likes }
          : story
      ));
    });

    setSocket(newSocket);

    return () => newSocket.close();
  }, [userId, token]);

  const fetchStories = (socket, userId) => {
    setLoading(true);
    socket.emit('get_stories', {
      user_id: userId,
      search: '',
      page: 1,
      limit: 10
    });
  };

  const likeStory = (storyId) => {
    socket?.emit('like_story', {
      user_id: userId,
      story_id: storyId
    });
  };

  return { stories, loading, likeStory };
}
```

## Testing

You can test the socket server using the included test client or tools like:
- [Socket.IO Client Tool](https://amritb.github.io/socketio-client-tool/)
- Postman (with WebSocket support)

## Project Structure

```
socket/
├── server.js                 # Main server file
├── db.js                     # Database connection
├── package.json              # Dependencies
├── .env                      # Environment variables
├── models/
│   └── story.model.js       # Story database operations
├── helpers/
│   └── story.helper.js      # Data formatting helpers
└── sockets/
    └── story.js             # Story socket event handlers
```

## Performance Optimizations

1. **Single Query Fetching**: All story data including likes count fetched in one query
2. **Efficient Like Checking**: User's liked stories checked with JOIN instead of N+1 queries
3. **Connection Pooling**: MySQL connection pool for better performance
4. **Broadcasting**: Real-time updates only to relevant clients

## Troubleshooting

### Port Already in Use
```bash
# Windows
netstat -ano | findstr :4005
taskkill /PID <PID> /F

# Linux/Mac
lsof -ti:4005 | xargs kill -9
```

### Database Connection Issues
- Verify database credentials in `.env`
- Ensure MySQL server is running
- Check Laravel database is accessible

### CORS Issues
- Update `cors.origin` in `server.js` to your frontend URL
- For development, `'*'` allows all origins

## License

MIT
