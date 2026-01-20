const StoryModel = require('../models/story.model');
const { sanitizeNearbyUsersPayload } = require('../helpers/story.helper');

module.exports = (socket, io) => {
  
  /**
   * Get nearby users with their current vehicle data
   * Optimized for real-time per-second requests
   */
  socket.on('get_nearby_users', async (data) => {
    console.log('Received get_nearby_users event with data:', data);

    try {
      const { user_id, latitude, longitude, radius, limit } = sanitizeNearbyUsersPayload(data);

      if (!user_id) {
        socket.emit('nearby_users_response', {
          status: 0,
          message: 'User ID is required',
          nearby_users: [],
          total_count: 0
        });
        return;
      }

      if (!latitude || !longitude) {
        socket.emit('nearby_users_response', {
          status: 0,
          message: 'Latitude and longitude are required',
          nearby_users: [],
          total_count: 0
        });
        return;
      }

      // Get nearby users with their current vehicle data
      const result = await StoryModel.getNearbyUsersWithVehicles(
        user_id,
        latitude,
        longitude,
        radius,
        limit
      );

      socket.emit('nearby_users_response', {
        status: 1,
        message: 'Nearby users retrieved successfully',
        nearby_users: result.users,
        total_count: result.totalCount,
        radius: String(radius),
        request_latitude: latitude,
        request_longitude: longitude
      });

    } catch (err) {
      console.error('Get nearby users error:', err.message);
      socket.emit('nearby_users_response', {
        status: 0,
        message: 'Failed to retrieve nearby users',
        nearby_users: [],
        total_count: 0
      });
    }
  });

};
