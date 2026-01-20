const pool = require('../db');

class StoryModel {
  /**
   * Get stories with user info, likes count, and user's like status
   * Optimized query with JOINs to minimize database calls
   */
  async getStories(userId, search = '', page = 1, limit = 10, lastStoryCreatedAt = '') {
    const offset = (page - 1) * limit;

    try {
      // Count total stories
      let countQuery, countParams;
      
      if (lastStoryCreatedAt) {
        countQuery = `
          SELECT COUNT(*) as total_story_count 
          FROM stories
          JOIN users ON users.id = stories.user_id 
          WHERE stories.deleted_at IS NULL
            AND stories.created_at > $1::timestamp
            ${search ? `AND (CAST(stories.title AS TEXT) ILIKE $2 
              OR CAST(stories.caption AS TEXT) ILIKE $2 
              OR CAST(users.name AS TEXT) ILIKE $2)` : ''}
        `;
        countParams = search ? [lastStoryCreatedAt, `%${search}%`] : [lastStoryCreatedAt];
      } else {
        countQuery = `
          SELECT COUNT(*) as total_story_count 
          FROM stories
          JOIN users ON users.id = stories.user_id 
          WHERE stories.deleted_at IS NULL
            ${search ? `AND (CAST(stories.title AS TEXT) ILIKE $1 
              OR CAST(stories.caption AS TEXT) ILIKE $1 
              OR CAST(users.name AS TEXT) ILIKE $1)` : ''}
        `;
        countParams = search ? [`%${search}%`] : [];
      }
      
      const countResult = await pool.query(countQuery, countParams);
      const totalStoryCount = countResult.rows[0]?.total_story_count || 0;

      // Get stories with all related data in one query
      let query, values;
      
      if (lastStoryCreatedAt && search) {
        query = `
          SELECT 
            stories.id as story_id,
            stories.user_id,
            stories.title,
            stories.caption,
            stories.description,
            stories.image,
            stories.status,
            stories.created_at,
            users.name as user_name,
            users.email as user_email,
            story_likes.id as user_like_id,
            (SELECT COUNT(id) FROM story_likes WHERE story_id = stories.id) as like_count
          FROM stories 
          JOIN users ON users.id = stories.user_id 
          LEFT JOIN story_likes ON story_likes.story_id = stories.id AND story_likes.user_id = $1
          WHERE stories.deleted_at IS NULL
            AND stories.created_at > $2::timestamp
            AND (CAST(stories.title AS TEXT) ILIKE $3 
              OR CAST(stories.caption AS TEXT) ILIKE $3 
              OR CAST(users.name AS TEXT) ILIKE $3)
          ORDER BY stories.created_at DESC 
          LIMIT $4 OFFSET $5
        `;
        values = [userId, lastStoryCreatedAt, `%${search}%`, limit, offset];
      } else if (lastStoryCreatedAt && !search) {
        query = `
          SELECT 
            stories.id as story_id,
            stories.user_id,
            stories.title,
            stories.caption,
            stories.description,
            stories.image,
            stories.status,
            stories.created_at,
            users.name as user_name,
            users.email as user_email,
            story_likes.id as user_like_id,
            (SELECT COUNT(id) FROM story_likes WHERE story_id = stories.id) as like_count
          FROM stories 
          JOIN users ON users.id = stories.user_id 
          LEFT JOIN story_likes ON story_likes.story_id = stories.id AND story_likes.user_id = $1
          WHERE stories.deleted_at IS NULL
            AND stories.created_at > $2::timestamp
          ORDER BY stories.created_at DESC 
          LIMIT $3 OFFSET $4
        `;
        values = [userId, lastStoryCreatedAt, limit, offset];
      } else if (!lastStoryCreatedAt && search) {
        query = `
          SELECT 
            stories.id as story_id,
            stories.user_id,
            stories.title,
            stories.caption,
            stories.description,
            stories.image,
            stories.status,
            stories.created_at,
            users.name as user_name,
            users.email as user_email,
            story_likes.id as user_like_id,
            (SELECT COUNT(id) FROM story_likes WHERE story_id = stories.id) as like_count
          FROM stories 
          JOIN users ON users.id = stories.user_id 
          LEFT JOIN story_likes ON story_likes.story_id = stories.id AND story_likes.user_id = $1
          WHERE stories.deleted_at IS NULL
            AND (CAST(stories.title AS TEXT) ILIKE $2 
              OR CAST(stories.caption AS TEXT) ILIKE $2 
              OR CAST(users.name AS TEXT) ILIKE $2)
          ORDER BY stories.created_at DESC 
          LIMIT $3 OFFSET $4
        `;
        values = [userId, `%${search}%`, limit, offset];
      } else {
        // No lastStoryCreatedAt and no search
        query = `
          SELECT 
            stories.id as story_id,
            stories.user_id,
            stories.title,
            stories.caption,
            stories.description,
            stories.image,
            stories.status,
            stories.created_at,
            users.name as user_name,
            users.email as user_email,
            story_likes.id as user_like_id,
            (SELECT COUNT(id) FROM story_likes WHERE story_id = stories.id) as like_count
          FROM stories 
          JOIN users ON users.id = stories.user_id 
          LEFT JOIN story_likes ON story_likes.story_id = stories.id AND story_likes.user_id = $1
          WHERE stories.deleted_at IS NULL
          ORDER BY stories.created_at DESC 
          LIMIT $2 OFFSET $3
        `;
        values = [userId, limit, offset];
      }

      const result = await pool.query(query, values);
      const stories = result.rows;

      return {
        stories,
        totalStoryCount,
        currentPage: page
      };
    } catch (error) {
      console.error('Error in getStories:', error.message);
      throw error;
    }
  }

  /**
   * Get single story details with likes and liked users
   */
  async getStoryDetails(storyId, userId) {
    try {
      const query = `
        SELECT 
          stories.id as story_id,
          stories.user_id,
          stories.title,
          stories.caption,
          stories.description,
          stories.image,
          stories.status,
          stories.created_at,
          users.name as user_name,
          users.email as user_email,
          story_likes.id as user_like_id,
          (SELECT COUNT(id) FROM story_likes WHERE story_id = stories.id) as like_count
        FROM stories 
        JOIN users ON users.id = stories.user_id 
        LEFT JOIN story_likes ON story_likes.story_id = stories.id AND story_likes.user_id = $1
        WHERE stories.id = $2 AND stories.deleted_at IS NULL
      `;

      const result = await pool.query(query, [userId, storyId]);
      const stories = result.rows;
      
      if (stories.length === 0) {
        return null;
      }

      // Get liked users
      const likedUsersQuery = `
        SELECT 
          users.id,
          users.name,
          users.email
        FROM story_likes
        JOIN users ON users.id = story_likes.user_id
        WHERE story_likes.story_id = $1
      `;

      const likedUsersResult = await pool.query(likedUsersQuery, [storyId]);
      const likedUsers = likedUsersResult.rows;

      return {
        story: stories[0],
        likedUsers
      };
    } catch (error) {
      console.error('Error in getStoryDetails:', error.message);
      throw error;
    }
  }

  /**
   * Like a story
   */
  async likeStory(userId, storyId) {
    try {
      // Check if already liked
      const existingResult = await pool.query(
        'SELECT id FROM story_likes WHERE user_id = $1 AND story_id = $2',
        [userId, storyId]
      );

      if (existingResult.rows.length > 0) {
        return { alreadyLiked: true };
      }

      // Create like
      await pool.query(
        'INSERT INTO story_likes (user_id, story_id, created_at, updated_at) VALUES ($1, $2, NOW(), NOW())',
        [userId, storyId]
      );

      // Get updated like count
      const countResult = await pool.query(
        'SELECT COUNT(id) as like_count FROM story_likes WHERE story_id = $1',
        [storyId]
      );

      return {
        alreadyLiked: false,
        likeCount: countResult.rows[0].like_count
      };
    } catch (error) {
      console.error('Error in likeStory:', error.message);
      throw error;
    }
  }

  /**
   * Unlike a story
   */
  async unlikeStory(userId, storyId) {
    try {
      // Check if liked
      const existingResult = await pool.query(
        'SELECT id FROM story_likes WHERE user_id = $1 AND story_id = $2',
        [userId, storyId]
      );

      if (existingResult.rows.length === 0) {
        return { notLiked: true };
      }

      // Delete like
      await pool.query(
        'DELETE FROM story_likes WHERE user_id = $1 AND story_id = $2',
        [userId, storyId]
      );

      // Get updated like count
      const countResult = await pool.query(
        'SELECT COUNT(id) as like_count FROM story_likes WHERE story_id = $1',
        [storyId]
      );

      return {
        notLiked: false,
        likeCount: countResult.rows[0].like_count
      };
    } catch (error) {
      console.error('Error in unlikeStory:', error.message);
      throw error;
    }
  }

  /**
   * Get user by token
   */
  async getUserByToken(token) {
    try {
      const result = await pool.query(
        'SELECT id, name, email FROM users WHERE user_access_token = $1',
        [token]
      );

      return result.rows.length > 0 ? result.rows[0] : null;
    } catch (error) {
      console.error('Error in getUserByToken:', error.message);
      throw error;
    }
  }

  /**
   * Update user ping timestamp
   */
  async updateLastPing(userId) {
    try {
      await pool.query(
        'UPDATE users SET updated_at = NOW() WHERE id = $1',
        [userId]
      );
    } catch (error) {
      console.error('Error in updateLastPing:', error.message);
      throw error;
    }
  }

  /**
   * Update user location (lat, long, last_ping_timestamp) and optionally vehicle speed and bearing_angle
   */
  async updateUserLocation(userId, latitude, longitude, vehicleId = null, speed = null, bearingAngle = null) {
    try {
      // Update user location and last ping timestamp
      await pool.query(
        'UPDATE users SET latitude = $1, longitude = $2, last_ping_timestamp = NOW(), updated_at = NOW() WHERE id = $3',
        [latitude, longitude, userId]
      );

      // If vehicle_id is provided, update vehicle speed and bearing_angle
      if (vehicleId) {
        if (speed && bearingAngle) {
          await pool.query(
            'UPDATE user_vehicles SET speed = $1, bearing_angle = $2, updated_at = NOW() WHERE id = $3 AND user_id = $4',
            [speed, bearingAngle, vehicleId, userId]
          );
        } else if (speed) {
          await pool.query(
            'UPDATE user_vehicles SET speed = $1, updated_at = NOW() WHERE id = $2 AND user_id = $3',
            [speed, vehicleId, userId]
          );
        } else if (bearingAngle) {
          await pool.query(
            'UPDATE user_vehicles SET bearing_angle = $1, updated_at = NOW() WHERE id = $2 AND user_id = $3',
            [bearingAngle, vehicleId, userId]
          );
        }
      }

      return { success: true };
    } catch (error) {
      console.error('Error in updateUserLocation:', error.message);
      throw error;
    }
  }

  /**
   * Get nearby users with their current vehicle data using Haversine formula
   * Optimized for real-time queries (per-second requests)
   */
  async getNearbyUsersWithVehicles(userId, latitude, longitude, radius = 5, limit = 100) {
    try {
      const lat = parseFloat(latitude);
      const lng = parseFloat(longitude);

      // Haversine formula to calculate distance in kilometers
      const haversineFormula = `
        ( 6371 * acos( 
          cos( radians($1) ) * 
          cos( radians(CAST(u.latitude AS DECIMAL(10,8))) ) * 
          cos( radians(CAST(u.longitude AS DECIMAL(11,8))) - radians($2) ) + 
          sin( radians($1) ) * 
          sin( radians(CAST(u.latitude AS DECIMAL(10,8))) ) 
        ) )
      `;

      const query = `
        SELECT 
          u.id,
          u.name,
          u.email,
          u.profile_picture,
          u.latitude,
          u.longitude,
          u.last_ping_timestamp,
          uv.id as vehicle_id,
          uv.make_id,
          uv.model_id,
          uv.year,
          uv.plate_number,
          uv.color_id,
          uv.picture as vehicle_picture,
          uv.speed,
          uv.bearing_angle,
          uv.vin,
          ${haversineFormula} AS distance
        FROM users u
        LEFT JOIN user_vehicles uv ON u.id = uv.user_id AND uv.is_current = 1 AND uv.deleted_at IS NULL
        WHERE 
          u.id != $3
          AND u.active = 1
          AND u.latitude IS NOT NULL 
          AND u.longitude IS NOT NULL
          AND trim(u.latitude) <> ''
          AND trim(u.longitude) <> ''
          AND (u.last_ping_timestamp IS NULL OR EXTRACT(EPOCH FROM (NOW() - u.last_ping_timestamp::timestamp)) < 60)
          AND ${haversineFormula} <= $4
        ORDER BY distance ASC
        LIMIT $5
      `;

      // Replace placeholders with actual values for logging
      let queryWithParams = query
        .replace(/\$1/g, lat)
        .replace(/\$2/g, lng)
        .replace(/\$3/g, userId)
        .replace(/\$4/g, radius)
        .replace(/\$5/g, limit);

      console.log('========== NEARBY USERS QUERY ==========');
      console.log('Raw Query:', query);
      console.log('Parameters:', [lat, lng, userId, radius, limit]);
      console.log('Full Query with Parameters:');
      console.log(queryWithParams);
      console.log('========================================');

      const result = await pool.query(query, [lat, lng, userId, radius, limit]);

      // Format the results
      const users = result.rows.map(row => ({
        user_id: String(row.id),
        name: row.name || '',
        email: row.email || '',
        profile_picture: row.profile_picture || '',
        latitude: row.latitude || '',
        longitude: row.longitude || '',
        distance: row.distance ? parseFloat(row.distance).toFixed(2) : '0',
        last_ping: row.last_ping_timestamp ? (typeof row.last_ping_timestamp === 'string' ? row.last_ping_timestamp : new Date(row.last_ping_timestamp).toISOString()) : null,
        current_vehicle: row.vehicle_id ? {
          vehicle_id: String(row.vehicle_id),
          make_id: String(row.make_id || '0'),
          model_id: String(row.model_id || '0'),
          year: row.year || '',
          plate_number: row.plate_number || '',
          vin: row.vin || '',
          color_id: String(row.color_id || '0'),
          vehicle_picture: row.vehicle_picture || '',
          speed: row.speed || '0',
          bearing_angle: row.bearing_angle || '0'
        } : null
      }));

      return {
        users: users,
        totalCount: users.length
      };

    } catch (error) {
      console.error('Error in getNearbyUsersWithVehicles:', error.message);
      throw error;
    }
  }
}

module.exports = new StoryModel();
