const StoryModel = require('../models/story.model');
const { parseStoryModel, parseLikedUsers, sanitizeGetStoriesPayload, sanitizeLikePayload, sanitizeLocationPayload } = require('../helpers/story.helper');

module.exports = (socket, io) => {
  
  /**
   * Get stories with search and pagination
   */
  socket.on('get_stories', async (data) => {
    console.log('Received get_stories event with data:', data);

    if (!data || Object.keys(data).length === 0) {
      console.log('Error: No data received');
      socket.emit('error', { message: 'Invalid request, no data provided' });
      return;
    }

    const { search = '', page = 1, limit = 10, user_id = 0, last_story_created_at = '' } = sanitizeGetStoriesPayload(data);

    console.log(`Params - Search: '${search}', Page: ${page}, Limit: ${limit}, User ID: ${user_id}, Last Created: '${last_story_created_at}'`);

    let storyCollection = [];
    
    try {
      const userId = user_id === 0 ? null : user_id;

      if (!userId) {
        io.to(socket.id).emit('observeStories', {
          status: 0,
          message: 'User ID is required',
          storyCollection: [],
          totalStoryCount: 0,
          currentPage: page
        });
        return;
      }

      // Fetch stories with optimized query
      const { stories, totalStoryCount, currentPage } = await StoryModel.getStories(
        userId,
        search,
        page,
        limit,
        last_story_created_at
      );

      // Parse and format stories
      for (let singleStoryData of stories) {
        const storyData = parseStoryModel(singleStoryData);
        storyCollection.push(storyData);
      }

      // Emit response
      io.to(socket.id).emit('observeStories', {
        status: 1,
        message: 'Stories fetched successfully',
        storyCollection: storyCollection,
        totalStoryCount: totalStoryCount,
        currentPage: currentPage
      });

    } catch (err) {
      console.error('Error fetching stories:', err);
      io.to(socket.id).emit('observeStories', {
        status: 2,
        message: 'Failed to fetch stories',
        storyCollection: storyCollection,
        totalStoryCount: 0,
        currentPage: page
      });
    }
  });

  /**
   * Get single story details
   */
  socket.on('get_story_details', async (data) => {
    console.log('Received get_story_details event with data:', data);

    try {
      const { story_id, user_id } = data;

      if (!story_id || !user_id) {
        socket.emit('story_details_response', {
          status: 0,
          message: 'Story ID and User ID are required',
          data: null
        });
        return;
      }

      const result = await StoryModel.getStoryDetails(story_id, user_id);

      if (!result) {
        socket.emit('story_details_response', {
          status: 0,
          message: 'Story not found',
          data: null
        });
        return;
      }

      const storyData = parseStoryModel(result.story);
      storyData.liked_users = parseLikedUsers(result.likedUsers);

      socket.emit('story_details_response', {
        status: 1,
        message: 'Story details fetched successfully',
        data: storyData
      });

    } catch (err) {
      console.error('Error fetching story details:', err);
      socket.emit('story_details_response', {
        status: 0,
        message: 'Failed to fetch story details',
        data: null
      });
    }
  });

  /**
   * Like a story
   */
  socket.on('like_story', async (data) => {
    console.log('Received like_story event with data:', data);

    let response_status = 0;
    let response_message = '';

    try {
      const { user_id, story_id } = sanitizeLikePayload(data);

      if (!user_id || !story_id) {
        socket.emit('like_story_response', {
          status: 0,
          message: 'User ID and Story ID are required',
          story_id: String(story_id),
          total_likes: '0',
          is_liked: '0'
        });
        return;
      }

      const result = await StoryModel.likeStory(user_id, story_id);

      if (result.alreadyLiked) {
        response_status = 0;
        response_message = 'You have already liked this story';
      } else {
        response_status = 1;
        response_message = 'Story liked successfully';
      }

      const responseData = {
        status: response_status,
        message: response_message,
        story_id: String(story_id),
        total_likes: String(result.likeCount || 0),
        is_liked: response_status === 1 ? '1' : '0'
      };

      socket.emit('like_story_response', responseData);

      // Broadcast to others that story was liked
      if (response_status === 1) {
        socket.broadcast.emit('story_liked', {
          story_id: String(story_id),
          total_likes: String(result.likeCount)
        });
      }

    } catch (err) {
      console.error('Like story error:', err.message);
      socket.emit('like_story_response', {
        status: 0,
        message: 'Failed to like story',
        story_id: String(data.story_id || 0),
        total_likes: '0',
        is_liked: '0'
      });
    }
  });

  /**
   * Unlike a story
   */
  socket.on('unlike_story', async (data) => {
    console.log('Received unlike_story event with data:', data);

    let response_status = 0;
    let response_message = '';

    try {
      const { user_id, story_id } = sanitizeLikePayload(data);

      if (!user_id || !story_id) {
        socket.emit('unlike_story_response', {
          status: 0,
          message: 'User ID and Story ID are required',
          story_id: String(story_id),
          total_likes: '0',
          is_liked: '1'
        });
        return;
      }

      const result = await StoryModel.unlikeStory(user_id, story_id);

      if (result.notLiked) {
        response_status = 0;
        response_message = 'You have not liked this story';
      } else {
        response_status = 1;
        response_message = 'Story unliked successfully';
      }

      const responseData = {
        status: response_status,
        message: response_message,
        story_id: String(story_id),
        total_likes: String(result.likeCount || 0),
        is_liked: response_status === 1 ? '0' : '1'
      };

      socket.emit('unlike_story_response', responseData);

      // Broadcast to others that story was unliked
      if (response_status === 1) {
        socket.broadcast.emit('story_unliked', {
          story_id: String(story_id),
          total_likes: String(result.likeCount)
        });
      }

    } catch (err) {
      console.error('Unlike story error:', err.message);
      socket.emit('unlike_story_response', {
        status: 0,
        message: 'Failed to unlike story',
        story_id: String(data.story_id || 0),
        total_likes: '0',
        is_liked: '1'
      });
    }
  });

  /**
   * Update user location (latitude, longitude, last_ping_timestamp)
   * and optionally update vehicle speed
   */
  socket.on('update_user_location', async (data) => {
    console.log('Received update_user_location event with data:', data);

    try {
      const { user_id, latitude, longitude, vehicle_id, speed, bearing_angle } = sanitizeLocationPayload(data);

      if (!user_id) {
        socket.emit('location_update_response', {
          status: 0,
          message: 'User ID is required'
        });
        return;
      }

      if (!latitude || !longitude) {
        socket.emit('location_update_response', {
          status: 0,
          message: 'Latitude and longitude are required'
        });
        return;
      }

      // Update user location and optionally vehicle speed and bearing_angle
      await StoryModel.updateUserLocation(user_id, latitude, longitude, vehicle_id, speed, bearing_angle);

      const responseData = {
        status: 1,
        message: vehicle_id ? 'Location and vehicle data updated successfully' : 'Location updated successfully',
        user_id: String(user_id),
        latitude: latitude,
        longitude: longitude
      };

      if (vehicle_id) {
        responseData.vehicle_id = String(vehicle_id);
        if (speed) responseData.speed = speed;
        if (bearing_angle) responseData.bearing_angle = bearing_angle;
      }

      socket.emit('location_update_response', responseData);

      // Broadcast location update to other users (for tracking/map features)
      const broadcastData = {
        user_id: String(user_id),
        latitude: latitude,
        longitude: longitude
      };
      
      if (vehicle_id) {
        broadcastData.vehicle_id = String(vehicle_id);
        if (speed) broadcastData.speed = speed;
        if (bearing_angle) broadcastData.bearing_angle = bearing_angle;
      }
      
      socket.broadcast.emit('user_location_updated', broadcastData);

    } catch (err) {
      console.error('Location update error:', err.message);
      socket.emit('location_update_response', {
        status: 0,
        message: 'Failed to update location'
      });
    }
  });

};
