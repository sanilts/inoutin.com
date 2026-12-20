-- Trash for blog posts: a trashed post has status 'trash', remembers the status it came from and when it went in.
-- Posts left in the trash for 30 days are deleted for good.
ALTER TABLE posts
  ADD COLUMN trashed_at   DATETIME     NULL,
  ADD COLUMN trashed_from VARCHAR(12)  NULL,
  ADD COLUMN trashed_by   INT UNSIGNED NULL,
  ADD KEY idx_trash (status, trashed_at);
