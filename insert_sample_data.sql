-- First, clear existing movies data
TRUNCATE TABLE movies CASCADE;

-- Insert sample data into movies table
INSERT INTO movies (title, description, release_date, duration, genre, language, director, cast_members, featured, status, poster_url) VALUES
('Avengers: Endgame', 'The Avengers take a final stand against Thanos in Marvel Studios'' conclusion to twenty-two films.', '2019-04-26', 181, 'Action, Adventure, Drama', 'English', 'Anthony Russo, Joe Russo', 'Robert Downey Jr., Chris Evans, Mark Ruffalo', true, 'Now Showing', 'https://m.media-amazon.com/images/M/MV5BMTc5MDE2ODcwNV5BMl5BanBnXkFtZTgwMzI2NzQ2NzM@._V1_.jpg'),
('Joker', 'In Gotham City, mentally troubled comedian Arthur Fleck is disregarded and mistreated by society.', '2019-10-04', 122, 'Crime, Drama, Thriller', 'English', 'Todd Phillips', 'Joaquin Phoenix, Robert De Niro, Zazie Beetz', true, 'Now Showing', 'https://m.media-amazon.com/images/M/MV5BNGVjNWI4ZGUtNzE0MS00YTJmLWE0ZDctN2ZiYTk2YmI3NTYyXkEyXkFqcGdeQXVyMTkxNjUyNQ@@._V1_.jpg'),
('Parasite', 'Greed and class discrimination threaten the newly formed symbiotic relationship between the wealthy Park family and the destitute Kim clan.', '2019-11-08', 132, 'Comedy, Drama, Thriller', 'Korean', 'Bong Joon Ho', 'Song Kang-ho, Lee Sun-kyun, Cho Yeo-jeong', false, 'Now Showing', 'https://m.media-amazon.com/images/M/MV5BYWZjMjk3ZTItODQ2ZC00NTY5LWE0ZDYtZTI3MjcwN2Q5NTVkXkEyXkFqcGdeQXVyODk4OTc3MTY@._V1_.jpg'),
('Dune', 'Feature adaptation of Frank Herbert''s science fiction novel about the son of a noble family entrusted with the protection of the most valuable asset in the galaxy.', '2021-10-22', 155, 'Action, Adventure, Drama', 'English', 'Denis Villeneuve', 'Timothée Chalamet, Rebecca Ferguson, Zendaya', true, 'Now Showing', 'https://m.media-amazon.com/images/M/MV5BN2FjNmEyNWMtYzM0ZS00NjIyLTg5YzYtYThlNTU3ZWEwZmVlXkEyXkFqcGdeQXVyMTkxNjUyNQ@@._V1_.jpg'),
('The Batman', 'When the Riddler, a sadistic serial killer, begins murdering key political figures in Gotham, Batman is forced to investigate the city''s hidden corruption.', '2022-03-04', 176, 'Action, Crime, Drama', 'English', 'Matt Reeves', 'Robert Pattinson, Zoë Kravitz, Jeffrey Wright', true, 'Coming Soon', 'https://m.media-amazon.com/images/M/MV5BMDdmMTBiNTYtMDIzNi00NGVlLWIzMDYtZTk3MTQ3NGQxZGEwXkEyXkFqcGdeQXVyMzMwOTU5MDk@._V1_.jpg');

-- Insert sample movies (only if they don't exist)
INSERT INTO movies (title, description, release_date, duration, genre, language, director, cast_members, poster_url, trailer_url, status, featured)
SELECT 'The Dark Knight', 'When the menace known as the Joker wreaks havoc and chaos on the people of Gotham, Batman must accept one of the greatest psychological and physical tests of his ability to fight injustice.', '2008-07-18', 152, 'Action, Crime, Drama', 'English', 'Christopher Nolan', 'Christian Bale, Heath Ledger, Aaron Eckhart', 'https://example.com/dark-knight.jpg', 'https://example.com/dark-knight-trailer.mp4', 'active', true
WHERE NOT EXISTS (SELECT 1 FROM movies WHERE title = 'The Dark Knight');

INSERT INTO movies (title, description, release_date, duration, genre, language, director, cast_members, poster_url, trailer_url, status, featured)
SELECT 'Inception', 'A thief who steals corporate secrets through the use of dream-sharing technology is given the inverse task of planting an idea into the mind of a C.E.O.', '2010-07-16', 148, 'Action, Sci-Fi, Thriller', 'English', 'Christopher Nolan', 'Leonardo DiCaprio, Joseph Gordon-Levitt, Ellen Page', 'https://example.com/inception.jpg', 'https://example.com/inception-trailer.mp4', 'active', true
WHERE NOT EXISTS (SELECT 1 FROM movies WHERE title = 'Inception');

-- Insert sample showtimes (only if they don't exist)
INSERT INTO showtimes (movie_id, screen_id, start_time, end_time, price)
SELECT m.movie_id, s.screen_id, '2024-03-20 10:00:00', '2024-03-20 12:32:00', 12.99
FROM movies m, screens s
WHERE m.title = 'The Dark Knight' AND s.screen_id = 1
AND NOT EXISTS (
    SELECT 1 FROM showtimes 
    WHERE movie_id = m.movie_id 
    AND screen_id = s.screen_id 
    AND start_time = '2024-03-20 10:00:00'
);

INSERT INTO showtimes (movie_id, screen_id, start_time, end_time, price)
SELECT m.movie_id, s.screen_id, '2024-03-20 13:00:00', '2024-03-20 15:32:00', 12.99
FROM movies m, screens s
WHERE m.title = 'The Dark Knight' AND s.screen_id = 1
AND NOT EXISTS (
    SELECT 1 FROM showtimes 
    WHERE movie_id = m.movie_id 
    AND screen_id = s.screen_id 
    AND start_time = '2024-03-20 13:00:00'
);

INSERT INTO showtimes (movie_id, screen_id, start_time, end_time, price)
SELECT m.movie_id, s.screen_id, '2024-03-20 11:00:00', '2024-03-20 13:28:00', 14.99
FROM movies m, screens s
WHERE m.title = 'Inception' AND s.screen_id = 2
AND NOT EXISTS (
    SELECT 1 FROM showtimes 
    WHERE movie_id = m.movie_id 
    AND screen_id = s.screen_id 
    AND start_time = '2024-03-20 11:00:00'
);

INSERT INTO showtimes (movie_id, screen_id, start_time, end_time, price)
SELECT m.movie_id, s.screen_id, '2024-03-20 14:00:00', '2024-03-20 16:28:00', 14.99
FROM movies m, screens s
WHERE m.title = 'Inception' AND s.screen_id = 2
AND NOT EXISTS (
    SELECT 1 FROM showtimes 
    WHERE movie_id = m.movie_id 
    AND screen_id = s.screen_id 
    AND start_time = '2024-03-20 14:00:00'
);

-- Insert sample user (only if it doesn't exist)
INSERT INTO users (username, email, password, full_name)
SELECT 'testuser', 'test@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Test User'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'testuser');

-- Insert sample booking (only if it doesn't exist)
INSERT INTO bookings (user_id, showtime_id, total_amount, status, payment_method)
SELECT u.user_id, s.showtime_id, 25.98, 'confirmed', 'Credit Card'
FROM users u, showtimes s, movies m
WHERE u.username = 'testuser' 
AND m.title = 'The Dark Knight'
AND s.movie_id = m.movie_id
AND s.start_time = '2024-03-20 10:00:00'
AND NOT EXISTS (
    SELECT 1 FROM bookings 
    WHERE user_id = u.user_id 
    AND showtime_id = s.showtime_id
);

-- Insert sample booked seats (only if they don't exist)
INSERT INTO booking_seats (booking_id, seat_id)
SELECT b.booking_id, s.seat_id
FROM bookings b, showtimes st, movies m, seats s
WHERE m.title = 'The Dark Knight'
AND st.movie_id = m.movie_id
AND st.start_time = '2024-03-20 10:00:00'
AND b.showtime_id = st.showtime_id
AND s.screen_id = st.screen_id
AND s.seat_number IN (1, 2)
AND NOT EXISTS (
    SELECT 1 FROM booking_seats 
    WHERE booking_id = b.booking_id 
    AND seat_id = s.seat_id
); 