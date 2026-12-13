-- Canvasfolio 1.0.7
-- Remove the obsolete introtext column.
-- The image relation must remain entry_id; the old project_id rename has
-- been removed because it conflicts with the component's current schema.
ALTER TABLE `#__canvasfolio_entries`
    DROP COLUMN IF EXISTS `introtext`;
