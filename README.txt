Daily Greens - Online Organic Grocery Store
Final Year Project (Diploma in IT)
Team: Chia Yu Shyan, Ting Wei Han, Yong Lei Hong


WHAT YOU NEED
- XAMPP (Apache + MySQL + PHP)
- A web browser (Chrome or Edge)
- An internet connection (for the fonts and the map on the Contact Us page)


HOW TO RUN THE WEBSITE
1. Copy this whole folder into C:\xampp\htdocs\
   (for example C:\xampp\htdocs\dailygreens).
2. Open the XAMPP Control Panel and press Start for Apache and MySQL.
3. Open http://localhost/phpmyadmin, go to the "Import" tab and import
   these files from the sql folder, one at a time, in this order:
     a. daily_greens.sql        - creates the database, products, categories
                                  and the admin account
     b. demo_data.sql           - (optional) 25 demo customers with orders,
                                  reviews, returns and messages
     c. refresh_demo_dates.sql  - (optional, after b) moves the demo dates so
                                  the newest order was placed yesterday
   If you already have an older daily_greens database, drop it first.
4. Open http://localhost/dailygreens/index.php
   (use your own folder name instead of "dailygreens").


DEMO ACCOUNTS
- Customer: any demo customer, for example
    username: aisyah_rahman    password: Greens@2026
  (all 25 demo customers use the same password)
  You can also create a new account on the Create Account page.
- Both login pages also ask a small math question (captcha). Type the answer first.
- Admin: click "Admin Panel" at the bottom of any page, then log in with
    username: admin    password: admin123
  This is the Superadmin, the only account that can add or delete admins.
  Its email is admin@dailygreens.my (use it on the Admin Forgot Password page).
  The admins it adds can use every other Admin page and change their own password.


HOW THE CODE IS ORGANISED
- Every page is a .php file. It connects to MySQL with
  include("dataconnection.php"), reads the data with mysqli_query /
  prepared statements, and prints the HTML with while loops.
- Forms are sent with method="post" back to the same page.
- header.php and footer.php are included by every shop page;
  Admin/header.php and Admin/footer.php by every Admin page.
- functions.php holds small functions used by many pages
  (money format, product card, voucher check, cancel order ...).
- main.js, account.js and Admin/admin.js only do small things on the page
  (side menu, banner pictures, show password, password rules).


GOOD TO KNOW
- Payments are simulated (Online Banking FPX, Credit / Debit Card, TNG eWallet, GrabPay,
  and Wallet Balance; no Cash on Delivery): no real money is taken.
- The wallet "Top Up" uses a simulated FPX bank selection screen or Credit / Debit Card check.
- Customers who enter their Birthday Date automatically receive a 20% Birthday Coupon on their birthday.
- Loyalty Points: customers earn 1 point per RM1 spent and can redeem points in My Rewards
  for personal vouchers (100 / 200 / 300 pts).
- Smart Budget Basket (planner.php) auto-picks an organic grocery basket for a chosen budget and goal.
- Compare Products (compare.php) lets customers compare up to 3 products side by side.
- Security Question: all 25 demo customers have the security question "What is your favourite fruit?"
  with answer "apple" (used on Forgot Password before showing the 6-digit verification code).
- Product Expiry: products can have a Best Before date; Admin Dashboard alerts on items expiring within 30 days.
- The website does not send real emails. The forgot-password code is shown on the screen,
  for customers and for admins.
- The card form at checkout and wallet top-up is a demo: any 16 numbers with a future expiry
  date will pass. The card details are checked but never saved. Do not use a real card.
- Delivery is only to Melaka addresses (postcodes 75000-78999).
  Self Pick-up at the store (paid online beforehand) can be chosen for any order.
