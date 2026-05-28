-- Migration: add scope column to candidates
-- Adds column 'scope' to indicate whether candidate is for SRC (all students) or DEPARTMENT
-- Run this on your MySQL database for the OPS project

ALTER TABLE candidates
    ADD COLUMN scope VARCHAR(20) NOT NULL DEFAULT 'SRC';

-- Ensure existing rows have a scope value
UPDATE candidates SET scope = 'SRC' WHERE scope IS NULL OR scope = '';
