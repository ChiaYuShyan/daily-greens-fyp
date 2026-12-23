CREATE DATABASE IF NOT EXISTS daily_greens;
USE daily_greens;

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  is_super TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL UNIQUE,
  price DECIMAL(10,2) NOT NULL,
  cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock_quantity INT NOT NULL DEFAULT 0,
  purchase_count INT NOT NULL DEFAULT 0,
  category VARCHAR(50) NOT NULL,
  subcategory VARCHAR(50) NOT NULL DEFAULT '',
  image VARCHAR(255) NOT NULL DEFAULT '',
  description VARCHAR(1000) NOT NULL DEFAULT '',
  facts VARCHAR(500) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  pack_size DECIMAL(10,2) NOT NULL DEFAULT 0,
  pack_unit VARCHAR(10) NOT NULL DEFAULT '',
  old_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  expiry_date DATE NULL,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_key VARCHAR(50) NOT NULL,
  label VARCHAR(100) NOT NULL,
  parent_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (parent_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  username VARCHAR(60) NOT NULL DEFAULT '',
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  birthday DATE NULL,
  points INT NOT NULL DEFAULT 0,
  secret_question VARCHAR(150) NOT NULL DEFAULT '',
  secret_answer_hash VARCHAR(255) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL DEFAULT '',
  avatar_path VARCHAR(255) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  notif_seen_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vouchers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL DEFAULT '',
  discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  max_discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  min_spend DECIMAL(10,2) NOT NULL DEFAULT 0,
  customer_id INT NULL,
  usage_limit INT NOT NULL DEFAULT 1,
  times_used INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  starts_at DATE NULL,
  ends_at DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(30) NOT NULL UNIQUE,
  customer_name VARCHAR(150) NOT NULL DEFAULT '',
  customer_id INT NULL,
  voucher_code VARCHAR(40) NULL,
  payment_method VARCHAR(40) NOT NULL DEFAULT 'Online Banking (FPX)',
  shipping_method VARCHAR(20) NOT NULL DEFAULT 'delivery',
  address VARCHAR(255) NOT NULL DEFAULT '',
  city VARCHAR(100) NOT NULL DEFAULT '',
  postcode VARCHAR(20) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  shipping DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  item_count INT NOT NULL DEFAULT 0,
  status VARCHAR(30) NOT NULL DEFAULT 'Preparing',
  delivered_at DATETIME NULL,
  received_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NULL,
  product_name VARCHAR(150) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL,
  refunded TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS return_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  order_item_id INT NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  reason VARCHAR(500) NOT NULL DEFAULT '',
  photo_path VARCHAR(255) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'Pending',
  admin_note VARCHAR(500) NOT NULL DEFAULT '',
  refund_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  reply VARCHAR(1000) NOT NULL DEFAULT '',
  replied_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  customer_id INT NULL,
  rating TINYINT NOT NULL,
  review_text TEXT NOT NULL,
  product_id INT NULL,
  order_id INT NULL,
  photo_path VARCHAR(255) NOT NULL DEFAULT '',
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallet (
  customer_id INT PRIMARY KEY,
  balance DECIMAL(10,2) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallet_transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  type VARCHAR(20) NOT NULL DEFAULT '',
  note VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  is_selected TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_addresses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  full_name VARCHAR(120) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  city VARCHAR(120) NOT NULL DEFAULT '',
  postcode VARCHAR(20) NOT NULL DEFAULT '',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  code VARCHAR(10) NOT NULL,
  attempts INT NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NULL,
  title VARCHAR(120) NOT NULL DEFAULT '',
  body VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS site_banner (
  id INT PRIMARY KEY DEFAULT 1,
  message VARCHAR(200) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
INSERT IGNORE INTO site_banner (id, message, is_active) VALUES (1, '', 0);

CREATE TABLE IF NOT EXISTS favorites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  product_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_alerts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  product_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_username VARCHAR(50) NOT NULL DEFAULT '',
  action VARCHAR(60) NOT NULL DEFAULT '',
  details VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO admins (id, username, email, password_hash, is_super) VALUES
  (1, 'admin', 'admin@dailygreens.my', '$2y$10$yaxFNcyM6wBnW/bGLVlyPeGrzkDWsrN0UUhyHomLB7qlhVIn6X9v.', 1);

INSERT IGNORE INTO categories (id, category_key, label, parent_id) VALUES
  (1, 'fresh',      'Fresh Produce',      NULL),
  (2, 'pantry',     'Pantry Essentials',  NULL),
  (3, 'snacks',     'Snacks & Beverages', NULL),
  (4, 'supplement', 'Supplement',         NULL),
  (5,  'vegetables', 'Vegetables',           1),
  (6,  'fruit',      'Fruit',                1),
  (7,  'oils',       'Oils',                 2),
  (8,  'grains',     'Grains',               2),
  (9,  'sugar',      'Sugar & Sweeteners',   2),
  (10, 'legumes',    'Legumes',              2),
  (11, 'oats_milk',  'Oats & Milk',          3),
  (12, 'snacks',     'Snacks',               3),
  (13, 'beverages',  'Beverages',            3),
  (14, 'vitamins',   'Vitamins',             4),
  (15, 'herbal',     'Herbal & Adaptogens',  4),
  (16, 'protein',    'Protein & Collagen',   4),
  (17, 'digestive',  'Digestive Support',    4);

INSERT IGNORE INTO products (name, price, cost_price, stock_quantity, category, subcategory, image, description, pack_size, pack_unit, old_price, facts) VALUES
  ('Fresh Cauliflower', 6.50, 3.90, 50, 'fresh', 'vegetables', 'Index_image/item_folder/Fresh_Food/Vegetables/Cauliflower.jpg', 'Crisp, snow-white cauliflower heads picked at peak freshness. A versatile low-carb base for rice, mash, roasting or curries.', 1, 'pcs', 7.90, 'Origin: Cameron Highlands, Malaysia\nStorage: Keep in the fridge crisper, use within 5 days'),
  ('Organic Carrots 500g', 4.90, 2.94, 50, 'fresh', 'vegetables', 'Index_image/item_folder/Fresh_Food/Vegetables/Carrot.jpg', 'Sweet, crunchy organic carrots grown without synthetic pesticides. Great for snacking raw, juicing or roasting.', 500, 'g', 0, 'Origin: Cameron Highlands, Malaysia\nStorage: Refrigerate, use within 2 weeks'),
  ('Fresh Lettuce', 3.90, 2.34, 50, 'fresh', 'vegetables', 'Index_image/item_folder/Fresh_Food/Vegetables/Fresh_Lettuce.jpg', 'Crisp, leafy lettuce harvested the same day it is packed. The everyday base for salads, wraps and burgers.', 1, 'pcs', 0, 'Origin: Cameron Highlands, Malaysia\nStorage: Keep chilled, best used within 4 days'),
  ('Baby Spinach 200g', 5.50, 3.30, 50, 'fresh', 'vegetables', 'Index_image/item_folder/Fresh_Food/Vegetables/Spinach.jpg', 'Tender baby spinach leaves, washed and ready to eat. Toss into salads, blend into smoothies or wilt into a quick side.', 200, 'g', 0, 'Origin: Cameron Highlands, Malaysia\nStorage: Refrigerate, use within 4 days'),
  ('Vine Tomatoes 500g', 7.50, 4.50, 50, 'fresh', 'vegetables', 'Index_image/item_folder/Fresh_Food/Vegetables/Vine_Tomatoes.jpg', 'Juicy vine-ripened tomatoes with full flavour, picked ripe on the vine rather than green. Perfect for salads, sauces and sandwiches.', 500, 'g', 8.90, 'Origin: Cameron Highlands, Malaysia\nStorage: Store at room temperature, refrigerate once fully ripe'),
  ('Red Apples 1kg', 8.90, 5.34, 50, 'fresh', 'fruit', 'Index_image/item_folder/Fresh_Food/Fruits/Apple.jpg', 'Crisp, sweet red apples - a reliable everyday snacking fruit, great in lunchboxes or sliced into salads.', 1, 'kg', 10.90, 'Origin: Imported\nStorage: Refrigerate, use within 2 weeks'),
  ('Cavendish Bananas 1kg', 4.50, 2.70, 50, 'fresh', 'fruit', 'Index_image/item_folder/Fresh_Food/Fruits/Banana.jpg', 'Naturally sweet Cavendish bananas, a quick source of energy for breakfast, smoothies or an on-the-go snack.', 1, 'kg', 0, 'Origin: Malaysia\nStorage: Keep at room temperature, away from direct sunlight'),
  ('Sunkist Oranges 1kg', 9.90, 5.94, 50, 'fresh', 'fruit', 'Index_image/item_folder/Fresh_Food/Fruits/Orange.jpg', 'Juicy, tangy-sweet oranges packed with vitamin C. Great for snacking, juicing or brightening up a fruit salad.', 1, 'kg', 0, 'Origin: Imported\nStorage: Refrigerate, use within 2 weeks'),
  ('Seedless Grapes 500g', 11.90, 7.14, 50, 'fresh', 'fruit', 'Index_image/item_folder/Fresh_Food/Fruits/Grapes.jpg', 'Sweet, crunchy seedless grapes, washed and ready to eat straight from the fridge - an easy snack for any time of day.', 500, 'g', 0, 'Origin: Imported\nStorage: Refrigerate, use within 1 week'),
  ('Cold-Pressed Avocado Oil 500ml', 34.90, 20.94, 50, 'pantry', 'oils', 'Index_image/item_folder/Pantry/Oils/Avocado_Oil.jpg', 'Cold-pressed avocado oil with a mild, buttery flavour and a high smoke point - great for cooking, roasting or drizzling over salads.', 500, 'ml', 39.90, 'Origin: Imported\nStorage: Store in a cool, dark place, away from direct sunlight'),
  ('Organic Millet 500g', 9.90, 5.94, 50, 'pantry', 'grains', 'Index_image/item_folder/Pantry/Grains/Millet.jpg', 'Organic millet grains, a gluten-free alternative to rice - light and fluffy once cooked, great in bowls, porridge or as a side.', 500, 'g', 0, 'Origin: Imported\nStorage: Store in a cool, dry place'),
  ('Organic Cane Sugar 1kg', 7.50, 4.50, 50, 'pantry', 'sugar', 'Index_image/item_folder/Pantry/Sugar_and_Sweeteners/Cane_Sugar.jpg', 'Unrefined organic cane sugar with a light golden colour and gentle molasses note - a straightforward swap for white sugar in everyday baking.', 1, 'kg', 0, 'Origin: Imported\nStorage: Store in a cool, dry place'),
  ('Raw Honey 500g', 24.90, 14.94, 50, 'pantry', 'sugar', 'Index_image/item_folder/Pantry/Sugar_and_Sweeteners/Honey.jpg', 'Raw, unprocessed honey straight from the hive - unheated to keep its natural flavour. Great in tea, on toast or drizzled over yoghurt.', 500, 'g', 28.90, 'Origin: Malaysia\nStorage: Store at room temperature, no refrigeration needed'),
  ('Pure Maple Syrup 250ml', 28.90, 17.34, 50, 'pantry', 'sugar', 'Index_image/item_folder/Pantry/Sugar_and_Sweeteners/Maple_Syrup.jpg', '100% pure maple syrup with a rich, warm sweetness - perfect over pancakes, oats or baked into desserts.', 250, 'ml', 0, 'Origin: Imported\nStorage: Refrigerate after opening'),
  ('Organic Black Beans 500g', 8.90, 5.34, 50, 'pantry', 'legumes', 'Index_image/item_folder/Pantry/Legumes/Black_Beans.jpg', 'Organic dried black beans, a versatile pantry staple for stews, salads and Mexican-style dishes. Soak before cooking for best results.', 500, 'g', 0, 'Origin: Imported\nStorage: Store in a cool, dry place'),
  ('Organic Chickpeas 500g', 6.90, 4.14, 50, 'pantry', 'legumes', 'Index_image/item_folder/Pantry/Legumes/Chickpeas.jpg', 'Organic dried chickpeas, perfect for hummus, curries and salads. Soak overnight before cooking for the best texture.', 500, 'g', 0, 'Origin: Imported\nStorage: Store in a cool, dry place'),
  ('Almond Milk 1L', 11.90, 7.14, 50, 'snacks', 'oats_milk', 'Index_image/item_folder/Snacks_and_Beverages/Oats_and_Milk/Almond_Milk.jpg', 'Smooth, lightly nutty almond milk - a plant-based swap for dairy milk in cereal, coffee or baking.', 1, 'L', 13.90, 'Type: Plant-based milk\nStorage: Refrigerate, shake well before use'),
  ('Organic Soy Milk 1L', 9.90, 5.94, 50, 'snacks', 'oats_milk', 'Index_image/item_folder/Snacks_and_Beverages/Oats_and_Milk/Organic_Soy_Milk.jpg', 'Organic soy milk with a naturally creamy texture - a protein-rich plant-based option for drinking, cooking or your morning coffee.', 1, 'L', 0, 'Type: Plant-based milk\nStorage: Refrigerate, shake well before use'),
  ('Organic Rolled Oats 1kg', 14.90, 8.94, 50, 'snacks', 'oats_milk', 'Index_image/item_folder/Snacks_and_Beverages/Oats_and_Milk/Organic_Oats.jpg', 'Organic rolled oats, quick to cook and endlessly versatile - porridge, overnight oats or baking, all in one pantry staple.', 1, 'kg', 0, 'Type: Whole grain\nStorage: Store in a cool, dry place'),
  ('Chia Seeds 250g', 13.50, 8.10, 50, 'snacks', 'snacks', 'Index_image/item_folder/Snacks_and_Beverages/Snacks/Chia_Seeds.jpg', 'Tiny chia seeds that swell into a gel when soaked - stir into overnight oats, smoothies or use as an egg substitute in baking.', 250, 'g', 0, 'Storage: Store in a cool, dry place\nBest for: Overnight oats, smoothies, baking'),
  ('Dried Cranberries 200g', 11.90, 7.14, 50, 'snacks', 'snacks', 'Index_image/item_folder/Snacks_and_Beverages/Snacks/Dried_Cranberries.jpg', 'Chewy, tangy-sweet dried cranberries - toss into salads, trail mix or baked goods for a burst of flavour.', 200, 'g', 13.90, 'Storage: Store in a cool, dry place, reseal after opening\nBest for: Salads, trail mix, baking'),
  ('Dried Figs 200g', 15.90, 9.54, 50, 'snacks', 'snacks', 'Index_image/item_folder/Snacks_and_Beverages/Snacks/Dried_Figs.jpg', 'Naturally sweet dried figs with a soft, chewy texture - a satisfying snack on their own or chopped into oats and baked goods.', 200, 'g', 0, 'Storage: Store in a cool, dry place, reseal after opening\nBest for: Snacking, oats, baking'),
  ('Flax Seeds 250g', 10.50, 6.30, 50, 'snacks', 'snacks', 'Index_image/item_folder/Snacks_and_Beverages/Snacks/Flax_Seeds.jpg', 'Finely balanced flax seeds, easy to sprinkle over cereal, yoghurt or blend into smoothies. Grind before eating for easier digestion.', 250, 'g', 0, 'Storage: Store in a cool, dry place, refrigerate after opening\nBest for: Cereal, yoghurt, smoothies'),
  ('Granola Bars (Box of 6)', 16.90, 10.14, 50, 'snacks', 'snacks', 'Index_image/item_folder/Snacks_and_Beverages/Snacks/Granola_Bars.jpg', 'Chewy oat granola bars with a lightly sweet crunch - a convenient grab-and-go snack for busy mornings or an afternoon energy boost.', 6, 'pcs', 19.90, 'Storage: Store in a cool, dry place\nBest for: On-the-go snacking'),
  ('Organic Raisins 250g', 8.50, 5.10, 50, 'snacks', 'snacks', 'Index_image/item_folder/Snacks_and_Beverages/Snacks/Raisins.jpg', 'Naturally sweet organic raisins - a simple snack on their own or stirred into oats, baking and trail mix.', 250, 'g', 0, 'Storage: Store in a cool, dry place, reseal after opening\nBest for: Snacking, oats, baking'),
  ('Walnuts 250g', 19.90, 11.94, 50, 'snacks', 'snacks', 'Index_image/item_folder/Snacks_and_Beverages/Snacks/Walnuts.jpg', 'Whole walnuts with a rich, earthy crunch - snack on them as they are, or chop into salads, oats and baking.', 250, 'g', 22.90, 'Storage: Store in a cool, dry place, refrigerate after opening for longer freshness\nBest for: Snacking, salads, baking'),
  ('Apple Cider Vinegar Drink 500ml', 12.90, 7.74, 50, 'snacks', 'beverages', 'Index_image/item_folder/Snacks_and_Beverages/Beverages/Apple_Vinegar_Drink.jpg', 'A lightly sweetened apple cider vinegar drink, chilled and ready to sip. A tangy, refreshing pick-me-up any time of day.', 500, 'ml', 0, 'Type: Ready-to-drink\nStorage: Refrigerate after opening, consume within 5 days'),
  ('Herbal Tea (20 Bags)', 9.50, 5.70, 50, 'snacks', 'beverages', 'Index_image/item_folder/Snacks_and_Beverages/Beverages/Herbal_Tea.jpg', 'A soothing blend of herbal tea bags, caffeine-free and easy to brew any time of day - morning, afternoon or right before bed.', 20, 'pcs', 0, 'Type: Caffeine-free herbal blend\nStorage: Store in a cool, dry place'),
  ('Kombucha 330ml', 10.90, 6.54, 50, 'snacks', 'beverages', 'Index_image/item_folder/Snacks_and_Beverages/Beverages/Kombucha.jpg', 'Lightly fizzy fermented kombucha with a crisp, tangy taste. Best served chilled straight from the fridge.', 330, 'ml', 12.90, 'Type: Fermented tea drink\nStorage: Keep refrigerated'),
  ('Vitamin C 1000mg', 29.90, 17.94, 50, 'supplement', 'vitamins', 'Index_image/item_folder/Supplement/Vitamins/Vitamin_C.jpg', 'High-strength vitamin C capsules to support a daily wellness routine.', 60, 'pcs', 34.90, 'Directions: Take 1 capsule daily with food\nForm: Capsule'),
  ('Vitamin D3 1000IU', 27.90, 16.74, 50, 'supplement', 'vitamins', 'Index_image/item_folder/Supplement/Vitamins/Vitamin_D3.jpg', 'Vitamin D3 capsules, useful for those with limited sun exposure, taken as part of a daily wellness routine.', 60, 'pcs', 0, 'Directions: Take 1 capsule daily with food\nForm: Capsule'),
  ('Daily Multivitamin', 38.90, 23.34, 50, 'supplement', 'vitamins', 'Index_image/item_folder/Supplement/Vitamins/Multivitamin.jpg', 'An everyday multivitamin capsule covering a broad range of essential vitamins and minerals as part of a balanced diet.', 60, 'pcs', 44.90, 'Directions: Take 1 capsule daily with food\nForm: Capsule'),
  ('Ashwagandha Capsules', 49.90, 29.94, 50, 'supplement', 'herbal', 'Index_image/item_folder/Supplement/Herbal_and_Adaptogens/Ashwagandha.jpg', 'Ashwagandha root extract capsules, an everyday adaptogen supplement taken as part of a wellness routine.', 60, 'pcs', 55.90, 'Directions: Take 1-2 capsules daily with food, or as advised by a healthcare professional\nForm: Capsule'),
  ('Collagen Peptides 300g', 89.00, 53.40, 50, 'supplement', 'protein', 'Index_image/item_folder/Supplement/Protein_and_Collagen/Collagen_Peptides.jpg', 'Unflavoured, easily dissolved collagen peptide powder - stir into coffee, smoothies or any drink as part of a daily routine.', 300, 'g', 0, 'Directions: Mix 1 scoop into any hot or cold drink daily\nForm: Powder'),
  ('Digestive Enzymes', 45.00, 27.00, 50, 'supplement', 'digestive', 'Index_image/item_folder/Supplement/Digestive_Support/Enzymes.jpg', 'A digestive enzyme blend capsule, taken alongside meals as part of a general wellness routine.', 60, 'pcs', 0, 'Directions: Take 1 capsule with meals, or as advised by a healthcare professional\nForm: Capsule');
