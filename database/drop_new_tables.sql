-- SQL script to drop the tables that were added today
-- Run this to remove the new tables and restore the original database structure

-- Drop the tables in reverse order to avoid foreign key constraints
DROP TABLE IF EXISTS `admin_actions`;
DROP TABLE IF EXISTS `vote_history`;
DROP TABLE IF EXISTS `settings`;

-- Show success message
SELECT 'New tables dropped successfully! Database restored to original state.' as message;
