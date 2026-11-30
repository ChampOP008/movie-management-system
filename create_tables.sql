-- Create movies table
CREATE TABLE movies (
    movie_id SERIAL PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    release_date DATE,
    duration INTEGER,
    genre VARCHAR(100),
    language VARCHAR(50),
    director VARCHAR(255),
    cast_members TEXT,
    poster_url VARCHAR(255),
    trailer_url VARCHAR(255),
    status VARCHAR(50) DEFAULT 'active',
    featured BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create theaters table
CREATE TABLE theaters (
    theater_id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(255),
    address TEXT,
    total_screens INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create screens table
CREATE TABLE screens (
    screen_id SERIAL PRIMARY KEY,
    theater_id INT REFERENCES theaters(theater_id),
    screen_name VARCHAR(50),
    seating_capacity INT,
    screen_type VARCHAR(50), -- Regular, IMAX, etc.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create showtimes table
CREATE TABLE showtimes (
    showtime_id SERIAL PRIMARY KEY,
    movie_id INTEGER REFERENCES movies(movie_id),
    screen_id INTEGER REFERENCES screens(screen_id),
    start_time TIMESTAMP NOT NULL,
    end_time TIMESTAMP NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create users table if it doesn't exist
CREATE TABLE IF NOT EXISTS users (
    user_id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255),
    role VARCHAR(20) DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create seats table
CREATE TABLE seats (
    seat_id SERIAL PRIMARY KEY,
    screen_id INTEGER REFERENCES screens(screen_id),
    seat_number INTEGER NOT NULL,
    row_number INTEGER NOT NULL,
    seat_type VARCHAR(20) DEFAULT 'standard',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(screen_id, seat_number)
);

-- Create bookings table
CREATE TABLE bookings (
    booking_id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL,
    showtime_id INTEGER REFERENCES showtimes(showtime_id),
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    payment_method VARCHAR(50)
);

-- Create booking_seats table
CREATE TABLE booking_seats (
    booking_id INTEGER REFERENCES bookings(booking_id),
    seat_id INTEGER REFERENCES seats(seat_id),
    PRIMARY KEY (booking_id, seat_id)
);

-- Add foreign key constraint for user_id in bookings table
ALTER TABLE bookings ADD CONSTRAINT fk_user_id FOREIGN KEY (user_id) REFERENCES users(user_id);

-- Insert sample data into movies table
INSERT INTO movies (title, description, release_date, duration, genre, language, director, cast_members, featured, status) VALUES
('Avengers: Endgame', 'The Avengers take a final stand against Thanos in Marvel Studios'' conclusion to twenty-two films.', '2019-04-26', 181, 'Action, Adventure, Drama', 'English', 'Anthony Russo, Joe Russo', 'Robert Downey Jr., Chris Evans, Mark Ruffalo', true, 'Now Showing'),
('Joker', 'In Gotham City, mentally troubled comedian Arthur Fleck is disregarded and mistreated by society.', '2019-10-04', 122, 'Crime, Drama, Thriller', 'English', 'Todd Phillips', 'Joaquin Phoenix, Robert De Niro, Zazie Beetz', true, 'Now Showing'),
('Parasite', 'Greed and class discrimination threaten the newly formed symbiotic relationship between the wealthy Park family and the destitute Kim clan.', '2019-11-08', 132, 'Comedy, Drama, Thriller', 'Korean', 'Bong Joon Ho', 'Song Kang-ho, Lee Sun-kyun, Cho Yeo-jeong', false, 'Now Showing'),
('Dune', 'Feature adaptation of Frank Herbert''s science fiction novel about the son of a noble family entrusted with the protection of the most valuable asset in the galaxy.', '2021-10-22', 155, 'Action, Adventure, Drama', 'English', 'Denis Villeneuve', 'Timothée Chalamet, Rebecca Ferguson, Zendaya', true, 'Now Showing'),
('The Batman', 'When the Riddler, a sadistic serial killer, begins murdering key political figures in Gotham, Batman is forced to investigate the city''s hidden corruption.', '2022-03-04', 176, 'Action, Crime, Drama', 'English', 'Matt Reeves', 'Robert Pattinson, Zoë Kravitz, Jeffrey Wright', true, 'Coming Soon');

-- Insert sample data into theaters table
INSERT INTO theaters (name, location, address, total_screens) VALUES
('CineStar Multiplex', 'Downtown', '123 Main Street, Downtown', 5),
('MovieMax', 'Westside Mall', '456 West Avenue, Westside Mall', 8),
('FilmHouse', 'Eastside', '789 East Boulevard, Eastside', 4); 

CREATE TABLE admins (
    admin_id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample seats for each screen
INSERT INTO seats (screen_id, seat_number, row_number, seat_type)
SELECT s.screen_id, n, (n-1) DIV 10 + 1, 'standard'
FROM screens s
CROSS JOIN generate_series(1, 100) n
WHERE NOT EXISTS (
    SELECT 1 FROM seats WHERE screen_id = s.screen_id
);