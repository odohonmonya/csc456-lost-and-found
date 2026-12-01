CREATE DATABASE IF NOT EXISTS lab4_shop;
USE lab4_shop;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    warranty VARCHAR(30)
);

INSERT INTO products (name, category, price, warranty) VALUES
('MacBook Pro', 'Laptops', 1200, '1 year'),
('iPhone 15', 'Phones', 999, '1 year'),
('Sony WH-1000XM5', 'Audio', 350, '2 years'),
('Dell XPS 13', 'Laptops', 1050, '2 years'),
('Samsung Galaxy S24', 'Phones', 899, '1 year');
