-- Conference website: sample data (all values are placeholders, edit freely)
-- Import AFTER schema.sql

USE conference_db;

INSERT INTO conference_info
  (title, theme, description, objectives, target_audience, topics,
   start_date, end_date, venue_name, address, latitude, longitude, capacity)
VALUES
  ('International Conference on Digital Innovation 2027',
   'Technology serving society',
   'Three days of talks, workshops and networking around modern software, data and AI.',
   'Share research results; connect students and professionals; discuss industry trends.',
   'Students, researchers, academics and industry professionals.',
   'Web development, Artificial intelligence, Cybersecurity, Data science',
   '2027-03-15 09:00:00', '2027-03-17 17:00:00',
   'Congress Center', '1 Example Avenue, Sample City',
   36.753800, 3.058800, 300);

-- Default admin account:  admin@conference.test  /  Admin@2026   (CHANGE IT after first login)
-- The two other rows are team members displayed on the public site (same sample password).
INSERT INTO organisateurs (name, email, password_hash, role, institution, photo) VALUES
  ('Admin Organizer', 'admin@conference.test',
   '$2y$10$Fs4FdY1RlKdGbc3P8LRUZO3RvBGtOw/AA9NmrE/k1AacFI5er1oKS',
   'General Chair', 'Sample University', NULL),
  ('Sara Benali', 'sara@conference.test',
   '$2y$10$Fs4FdY1RlKdGbc3P8LRUZO3RvBGtOw/AA9NmrE/k1AacFI5er1oKS',
   'Program Chair', 'Sample University', NULL),
  ('Karim Haddad', 'karim@conference.test',
   '$2y$10$Fs4FdY1RlKdGbc3P8LRUZO3RvBGtOw/AA9NmrE/k1AacFI5er1oKS',
   'Logistics Manager', 'Sample Institute', NULL);

INSERT INTO intervenants (name, photo, bio, topic) VALUES
  ('Dr. Amina Rahal', NULL, 'Researcher in machine learning with 10 years of experience.', 'AI for everyone'),
  ('Prof. Yacine Messaoud', NULL, 'Professor of computer security and applied cryptography.', 'Securing modern web apps'),
  ('Lina Cherif', NULL, 'Senior full-stack engineer and open-source contributor.', 'From idea to production');

INSERT INTO programme (day, start_time, end_time, title, intervenant_id, room) VALUES
  ('2027-03-15', '09:30:00', '10:30:00', 'Opening keynote: AI for everyone', 1, 'Main Hall'),
  ('2027-03-15', '11:00:00', '12:30:00', 'Workshop: Securing modern web apps', 2, 'Room A'),
  ('2027-03-16', '09:30:00', '11:00:00', 'Talk: From idea to production', 3, 'Main Hall'),
  ('2027-03-16', '14:00:00', '15:30:00', 'Panel: Students and the job market', NULL, 'Room B'),
  ('2027-03-17', '10:00:00', '11:30:00', 'Closing session and awards', NULL, 'Main Hall');
