# MobileHub - Online Mobile Shopping Website

MobileHub is an online mobile phone shopping website built with **PHP and MySQL** as a DBMS project. Customers can browse phones, filter and sort them, add them to a cart and place orders. Admins can manage products and orders.

## Features

**For customers**
- Home page with an animated hero banner, offers and an opening intro
- Browse phones with brand, price range and sort filters (low to high, high to low, newest)
- Search by phone name or brand
- Product details page with specifications
- Customer reviews and ratings
- Shopping cart and checkout
- Order confirmation page
- Register and login pages with an animated design

**For admins**
- Admin dashboard
- Add new phones
- Manage products (edit and delete)
- View and manage orders and users

## Tech Stack

- PHP (backend)
- MySQL (database)
- HTML, CSS and JavaScript (frontend)

## Project Structure

```
mobile_shop/
├── admin/              Admin pages (dashboard, products, orders, users)
├── images/             Phone images
├── includes/           Shared header, footer and configuration files
├── index.php           Home page
├── search.php          Search results
├── product_detail.php  Product details and reviews
├── cart.php            Shopping cart
├── checkout.php        Checkout
├── login.php           Login
├── register.php        Sign up
├── styles.css          Styling
├── reviews.sql         Reviews table
└── sample_phones.sql   Sample phone data
```

## How to Run Locally

1. Install **PHP** and **MySQL** on your computer.
2. Download or clone this repository:
   ```
   git clone https://github.com/sadamvarshitha/Online-Mobile-shopping-database.git
   ```
3. Create a MySQL database named `mobile_shop` and import the project's SQL files (including `sample_phones.sql` and `reviews.sql`).
4. Open `mobile_shop/db_connect.php` and enter your own MySQL username and password:
   ```php
   $conn = mysqli_connect("localhost", "root", "your_password", "mobile_shop");
   ```
5. Open a terminal inside the `mobile_shop` folder and start the server:
   ```
   php -S localhost:8000
   ```
6. Open `http://localhost:8000` in your browser.

## Admin Access

Create an admin user in the `users` table of the database, then log in and open the Admin menu. (Never share or commit real passwords.)

## Screenshots
![Home page](home.png.jpeg)
![Login page](login.png.jpeg)
![Admin dashboard](dashboard.png.jpeg)


## Author

**Varshitha Sadam**
B.Tech CSE, SRM University AP
GitHub: [sadamvarshitha](https://github.com/sadamvarshitha)
