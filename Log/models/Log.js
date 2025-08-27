const mongoose = require("mongoose");

const logSchema = new mongoose.Schema(
  {
    timestamp: {
      type: Date,
      default: Date.now,
      index: true,
    },
    level: {
      type: String,
      
      enum: ["INFO", "WARN", "ERROR", "DEBUG"],
      index: true,
    },
    service: {
      type: String,
      
      index: true,
    },
    event: {
      type: String,
      index: true,
    },
    userId: {
      type: String,
      default: "anonymous",
      index: true,
    },
    ipAddress: {
      type: String,
      index: true,
    },
    description: {
      type: String,
      
    },
    correlationId: {
      type: String,
      index: true,
    },
    metadata: {
      browser: {
        type: String,
        default: "unknown",
      },
      os: {
        type: String,
        default: "unknown",
      },
      location: {
        type: String,
        default: "unknown",
      },
      details: {
        type: mongoose.Schema.Types.Mixed,
        default: {},
      },
    },
    environment: {
      type: String,
      default: "development",
    },
  },
  {
    timestamps: true,
  }
);

// Indexes for efficient querying
logSchema.index({ timestamp: -1, level: 1, service: 1 });
logSchema.index({ correlationId: 1 });
logSchema.index({ userId: 1, timestamp: -1 });
logSchema.index({ service: 1, event: 1, timestamp: -1 });
logSchema.index({ level: 1, timestamp: -1 });
logSchema.index({ ipAddress: 1, timestamp: -1 });

// Text index for searching descriptions
logSchema.index({ description: "text" });

// Static methods for common queries
logSchema.statics.findByCorrelationId = function(correlationId) {
  return this.find({ correlationId }).sort({ timestamp: 1 });
};

logSchema.statics.findByUser = function(userId, limit = 100) {
  return this.find({ userId })
    .sort({ timestamp: -1 })
    .limit(limit);
};

logSchema.statics.findByService = function(service, level = null, limit = 100) {
  const query = { service };
  if (level) query.level = level;
  
  return this.find(query)
    .sort({ timestamp: -1 })
    .limit(limit);
};

logSchema.statics.findByEvent = function(event, service = null, limit = 100) {
  const query = { event };
  if (service) query.service = service;
  
  return this.find(query)
    .sort({ timestamp: -1 })
    .limit(limit);
};

logSchema.statics.findErrors = function(service = null, limit = 100) {
  const query = { level: "ERROR" };
  if (service) query.service = service;
  
  return this.find(query)
    .sort({ timestamp: -1 })
    .limit(limit);
};

logSchema.statics.findByTimeRange = function(startTime, endTime, filters = {}) {
  const query = {
    timestamp: {
      $gte: new Date(startTime),
      $lte: new Date(endTime)
    },
    ...filters
  };
  
  return this.find(query).sort({ timestamp: -1 });
};

logSchema.statics.getLogStats = function(service = null, timeRange = 'today') {
  let startTime;
  const now = new Date();
  
  switch(timeRange) {
    case 'hour':
      startTime = new Date(now.getTime() - 60 * 60 * 1000);
      break;
    case 'today':
      startTime = new Date(now.getFullYear(), now.getMonth(), now.getDate());
      break;
    case 'week':
      startTime = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
      break;
    default:
      startTime = new Date(now.getTime() - 24 * 60 * 60 * 1000);
  }
  
  const match = { timestamp: { $gte: startTime } };
  if (service) match.service = service;
  
  return this.aggregate([
    { $match: match },
    {
      $group: {
        _id: {
          level: "$level",
          service: "$service"
        },
        count: { $sum: 1 },
        latestTimestamp: { $max: "$timestamp" }
      }
    },
    { $sort: { "_id.level": 1, "_id.service": 1 } }
  ]);
};

module.exports = mongoose.model("Log", logSchema);
