const moment = require('moment');

/**
 * Parse and format story data
 */
function parseStoryModel(storyData) {
  const createdAt = moment(storyData.created_at);
  const diffHours = moment().diff(createdAt, 'hours');
  
  return {
    id: String(storyData.story_id),
    user_id: String(storyData.user_id),
    title: String(storyData.title || ''),
    caption: String(storyData.caption || ''),
    description: String(storyData.description || ''),
    image: String(storyData.image || ''),
    status: String(storyData.status || '1'),
    created_at: String(storyData.created_at),
    created_time: diffHours >= 24 
      ? createdAt.format('DD MMM YYYY, hh:mm A')
      : createdAt.fromNow(),
    total_likes: String(storyData.like_count || 0),
    is_liked: storyData.user_like_id ? '1' : '0',
    user: {
      id: String(storyData.user_id),
      name: String(storyData.user_name || ''),
      email: String(storyData.user_email || '')
    }
  };
}

/**
 * Parse liked users
 */
function parseLikedUsers(users) {
  return users.map(user => ({
    id: String(user.id),
    name: String(user.name || ''),
    email: String(user.email || '')
  }));
}

/**
 * Sanitize get stories payload
 */
function sanitizeGetStoriesPayload(data) {
  return {
    search: typeof data.search === 'string' ? data.search : '',
    page: parseInt(data.page) || 1,
    limit: parseInt(data.limit) || 10,
    user_id: parseInt(data.user_id) || 0,
    last_story_created_at: typeof data.last_story_created_at === 'string' ? data.last_story_created_at : ''
  };
}

/**
 * Sanitize like/unlike payload
 */
function sanitizeLikePayload(data) {
  return {
    user_id: parseInt(data.user_id) || 0,
    story_id: parseInt(data.story_id) || 0
  };
}

/**
 * Sanitize location update payload
 */
function sanitizeLocationPayload(data) {
  return {
    user_id: parseInt(data.user_id) || 0,
    latitude: typeof data.latitude === 'string' || typeof data.latitude === 'number' ? String(data.latitude) : '',
    longitude: typeof data.longitude === 'string' || typeof data.longitude === 'number' ? String(data.longitude) : '',
    vehicle_id: data.vehicle_id ? parseInt(data.vehicle_id) : null,
    speed: data.speed ? String(data.speed) : null,
    bearing_angle: data.bearing_angle ? String(data.bearing_angle) : null
  };
}

/**
 * Sanitize nearby users request payload
 */
function sanitizeNearbyUsersPayload(data) {
  return {
    user_id: parseInt(data.user_id) || 0,
    latitude: typeof data.latitude === 'string' || typeof data.latitude === 'number' ? String(data.latitude) : '',
    longitude: typeof data.longitude === 'string' || typeof data.longitude === 'number' ? String(data.longitude) : '',
    radius: data.radius ? parseFloat(data.radius) : 5,
    limit: data.limit ? parseInt(data.limit) : 100
  };
}

module.exports = {
  parseStoryModel,
  parseLikedUsers,
  sanitizeGetStoriesPayload,
  sanitizeLikePayload,
  sanitizeLocationPayload,
  sanitizeNearbyUsersPayload
};
