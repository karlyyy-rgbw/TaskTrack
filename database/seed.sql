-- Fictional local demonstration data. Log in as demo@tasktrack.example with TaskTrackDemo2026!
-- Use a separate development database. Relative deadlines are set on initial import.
SET SESSION time_zone = '+08:00';
START TRANSACTION;

INSERT INTO users (name, email, password_hash)
VALUES ('Alex Reyes', 'demo@tasktrack.example', '$argon2id$v=19$m=65536,t=4,p=1$MFloVkxDYzZPQVU5VDZnbg$VMB2xnnF3apX+qMD3hAAqUSfMPF+/3rCkLJ2h2mcPMQ')
ON DUPLICATE KEY UPDATE id = id;

SELECT id INTO @demo_user FROM users WHERE email = 'demo@tasktrack.example';

INSERT INTO assignments (user_id, title, subject, description, due_date, status)
SELECT @demo_user, sample.title, sample.subject, sample.description, sample.due_date, sample.status
FROM (
    SELECT 'Research outline' AS title, 'Software Engineering' AS subject,
           'Prepare the scope and draft sections 1–3.' AS description,
           CURRENT_DATE - INTERVAL 2 DAY AS due_date, 'Pending' AS status
    UNION ALL SELECT 'Normalize the enrollment tables', 'Database Systems',
           'Bring the example tables to third normal form.', CURRENT_DATE, 'In Progress'
    UNION ALL SELECT 'Set up the lab environment', 'Computer Networks',
           'Submit the annotated lab notes.', CURRENT_DATE + INTERVAL 1 DAY, 'Completed'
    UNION ALL SELECT 'Responsive layout exercise', 'Web Development',
           'Check the cards at mobile and desktop widths.', CURRENT_DATE + INTERVAL 3 DAY, 'In Progress'
    UNION ALL SELECT 'Database design review', 'Database Systems',
           'Review the ER diagram and example queries.', CURRENT_DATE + INTERVAL 5 DAY, 'Pending'
) AS sample
WHERE NOT EXISTS (
    SELECT 1 FROM assignments AS existing WHERE existing.user_id = @demo_user AND existing.title = sample.title
);

COMMIT;
