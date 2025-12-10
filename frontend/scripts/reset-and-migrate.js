#!/usr/bin/env node

import { MongoClient } from "mongodb";
import { spawnSync } from "child_process";
import fs from "fs";
import path from "path";
import { fileURLToPath } from "url";

// Get __dirname equivalent in ES modules
const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

// Read MongoDB URI from frontend .env file
function getMongoUri() {
  const envPath = path.join(__dirname, "../.env");
  if (!fs.existsSync(envPath)) {
    console.error("Frontend .env file not found at:", envPath);
    process.exit(1);
  }

  const envContent = fs.readFileSync(envPath, "utf8");
  const mongoUriMatch = envContent.match(/MONGODB_URI=(.+)/);

  if (!mongoUriMatch) {
    console.error("MONGODB_URI not found in .env file");
    process.exit(1);
  }

  return mongoUriMatch[1].trim();
}

// Drop MongoDB collections (instead of entire database)
async function dropCollections() {
  const uri = getMongoUri();
  console.log("🔄 Connecting to MongoDB...");

  const client = new MongoClient(uri);

  try {
    await client.connect();
    const db = client.db("tudelft");

    console.log("🗂️  Getting list of existing collections...");
    const collections = await db.listCollections().toArray();

    if (collections.length === 0) {
      console.log("ℹ️  No collections found, database is already clean");
      return;
    }

    console.log(`💥 Dropping ${collections.length} collections...`);

    for (const collection of collections) {
      try {
        await db.collection(collection.name).drop();
        console.log(`✅ Dropped collection: ${collection.name}`);
      } catch (error) {
        console.log(`⚠️  Could not drop ${collection.name}: ${error.message}`);
      }
    }

    console.log("✅ Collections cleanup completed");
  } catch (error) {
    console.error("❌ Error dropping collections:", error.message);
    process.exit(1);
  } finally {
    await client.close();
  }
}

// Populate MongoDB with data from migration files
async function populateDatabase() {
  const uri = getMongoUri();
  const migrationDir = path.join(__dirname, "migration");

  if (!fs.existsSync(migrationDir)) {
    console.error("❌ Migration directory not found at:", migrationDir);
    process.exit(1);
  }

  console.log("🔄 Populating MongoDB with migration data...");

  const client = new MongoClient(uri);

  try {
    await client.connect();
    const db = client.db("tudelft");

    // Get all JSON files from migration directory
    const migrationFiles = fs.readdirSync(migrationDir).filter((file) => file.endsWith(".json"));

    for (const file of migrationFiles) {
      const collectionName = file.replace(".json", "");
      const filePath = path.join(migrationDir, file);

      console.log(`📄 Processing ${file}...`);

      try {
        const data = JSON.parse(fs.readFileSync(filePath, "utf8"));

        if (Array.isArray(data) && data.length > 0) {
          // Drop collection if it exists
          await db
            .collection(collectionName)
            .drop()
            .catch(() => {}); // Ignore error if collection doesn't exist

          // Insert data
          await db.collection(collectionName).insertMany(data);
          console.log(`✅ Inserted ${data.length} records into ${collectionName}`);
        } else {
          console.log(`⚠️  Skipping ${file} - no data or invalid format`);
        }
      } catch (error) {
        console.error(`❌ Error processing ${file}:`, error.message);
      }
    }

    console.log("✅ Database population completed successfully");
  } catch (error) {
    console.error("❌ Error populating database:", error.message);
    process.exit(1);
  } finally {
    await client.close();
  }
}

// Main function
async function main() {
  console.log("🚀 Starting MongoDB reset and migration process...\n");

  try {
    // Step 1: Drop MongoDB collections
    await dropCollections();

    // Step 2: Populate with migration data
    await populateDatabase();

    console.log("\n🎉 MongoDB reset and migration completed successfully!");
    console.log("🔄 MongoDB is now fresh with data from frontend/scripts/migration/*.json files.");
  } catch (error) {
    console.error("\n💥 Process failed:", error.message);
    process.exit(1);
  }
}

// Check if mongodb package is installed
try {
  await import("mongodb");
} catch (error) {
  console.error("❌ MongoDB package not found. Install it with:");
  console.error("   npm install mongodb");
  console.error("   or");
  console.error("   cd frontend && npm install mongodb");
  process.exit(1);
}

// Run the script
main();
