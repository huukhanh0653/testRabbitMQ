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
      required: true,
      enum: ["info", "warn", "error", "debug"],
      index: true,
    },
    message: {
      type: String,
      required: true,
    },
    service: {
      type: String,
      required: true,
      index: true,
    },
    metadata: {
      type: mongoose.Schema.Types.Mixed,
      default: {},
    },
    environment: {
      type: String,
      default: "development",
    },
    correlationId: {
      type: String,
      index: true,
    },
  },
  {
    timestamps: true,
  }
);

// Index for efficient querying
logSchema.index({ timestamp: -1, level: 1, service: 1 });

module.exports = mongoose.model("Log", logSchema);
