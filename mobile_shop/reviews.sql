CREATE TABLE IF NOT EXISTS reviews (
    review_id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    mobile_id INT NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NOT NULL,
    review_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id),
    UNIQUE KEY unique_review_per_user_mobile (user_id, mobile_id),
    KEY idx_reviews_mobile (mobile_id),
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_mobile FOREIGN KEY (mobile_id) REFERENCES mobiles (mobile_id) ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @reviews_unique_key_exists = (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'reviews'
      AND index_name = 'unique_review_per_user_mobile'
);
SET @reviews_unique_key_statement = IF(
    @reviews_unique_key_exists = 0,
    'ALTER TABLE reviews ADD UNIQUE KEY unique_review_per_user_mobile (user_id, mobile_id)',
    'SELECT 1'
);
PREPARE reviews_unique_key_migration FROM @reviews_unique_key_statement;
EXECUTE reviews_unique_key_migration;
DEALLOCATE PREPARE reviews_unique_key_migration;
