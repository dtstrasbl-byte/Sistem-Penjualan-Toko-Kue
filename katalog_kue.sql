/*
SQLyog Ultimate v13.1.1 (64 bit)
MySQL - 10.4.32-MariaDB : Database - katalog_kue
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`katalog_kue` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `katalog_kue`;

/*Table structure for table `admin` */

DROP TABLE IF EXISTS `admin`;

CREATE TABLE `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `admin` */

insert  into `admin`(`id`,`username`,`password`,`created_at`) values 
(2,'admin','$2y$10$bMPU2Mc2IMsEnuUGFdzU5OVNnqkw60LYBMgiIO7LfnMCM5aJgGa62','2025-01-27 21:45:16');

/*Table structure for table `customers` */

DROP TABLE IF EXISTS `customers`;

CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `customers` */

insert  into `customers`(`id`,`nama`,`email`,`password`,`phone`,`alamat`,`created_at`,`updated_at`) values 
(1,'Duta Satria Sabil','satriasabil514@gmail.com','$2y$10$YPGGwixgbfe7/f9vuhmQtuGO27.hP7Hk.DAzA96QrBaI9RUcKkfl2','85832820449','way halim','2026-05-08 19:51:18','2026-05-08 19:51:18'),
(2,'Test User','test@example.com','$2y$10$FY18bk8cLS9Pvd8TcH4Giu2ec2Jn.iDWvFod5nZl3eO0g0FIo6iEW','08123456789','Test Address','2026-05-12 07:46:56','2026-05-12 07:46:56'),
(3,'derix','derik@gmail.com','$2y$10$AJj6W776paPxRyh2slD50eyA50MtTAaPfQNHczq4DH/a99.aDKsjO','08675687564','kedaton','2026-10-20 15:35:39','2026-10-20 15:35:39'),
(4,'faris','faris@gmail.com','$2y$10$SuQbwqwTkxYxx99DAeRrZ.c7wXdnHpLyM1MvIw4rifS1.ChjiB/DS','85832820449','lampung','2026-10-29 22:58:19','2026-10-29 22:58:19');

/*Table structure for table `kategori` */

DROP TABLE IF EXISTS `kategori`;

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama` (`nama`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `kategori` */

insert  into `kategori`(`id`,`nama`,`deskripsi`,`created_at`,`updated_at`) values 
(1,'Kue Basah','Berbagai macam kue basah tradisional','2025-01-12 18:21:28','2025-01-12 18:21:28'),
(2,'Kue Kering','Koleksi kue kering dan cookies','2025-01-12 18:21:28','2025-01-12 18:21:28'),
(3,'Roti','Aneka roti segar setiap hari','2025-01-12 18:21:28','2025-01-12 18:21:28'),
(5,'Jajanan','','2025-01-12 18:38:18','2025-01-12 18:38:18');

/*Table structure for table `kue` */

DROP TABLE IF EXISTS `kue`;

CREATE TABLE `kue` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` decimal(10,2) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `stok` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `kue` */

insert  into `kue`(`id`,`nama`,`deskripsi`,`harga`,`gambar`,`kategori`,`created_at`,`stok`) values 
(1,'Marmer Cake Premium','lembut',160000.00,'6783a86017bc1.jpg','Roti','2025-01-12 18:32:48',35),
(2,'Brownis Aneka Toping S','lezat',55000.00,'6783a89fd11ef.jpg','Kue Kering','2025-01-12 18:33:51',27),
(3,'Brownies Aneka Toping XL','lezat',100000.00,'6783a93c8377d.jpg','Kue Kering','2025-01-12 18:36:28',9),
(4,'Jajanan Pasar S','Ukuran S Isi 8pcs',30000.00,'6783a9a0a319c.jpg','Jajanan','2025-01-12 18:38:08',10),
(5,'Jajanan Pasar L','Ukuran L Isi 12pcs',50000.00,'6783a9d9728a3.jpg','Jajanan','2025-01-12 18:39:05',10),
(6,'Jajanan pasar XL','ukuran xl 20pcs',75000.00,'6783ad074f5a6.jpg','Jajanan','2025-01-12 18:52:39',10),
(7,'Brownies Cheese L','enak',65000.00,'6783adf77516c.jpg','Kue Kering','2025-01-12 18:56:39',10),
(8,'Brownies Cheese XL','enak',130000.00,'6783ae1d3515e.jpg','Kue Kering','2025-01-12 18:57:17',10),
(9,'Bolu Tape Keju L','lezat',30000.00,'6783ae4caf94d.jpg','Kue Basah','2025-01-12 18:58:04',9),
(10,'Bolu Tape Keju','lezat',55000.00,'6783ae786a3e2.jpg','Kue Basah','2025-01-12 18:58:48',10),
(11,'Banana Strudle L','lembut',30000.00,'6783aebff12e5.jpg','Kue Basah','2025-01-12 18:59:59',8),
(12,'Banana Strudle XL','lembut',50000.00,'6783aef5d80a3.jpg','Kue Basah','2025-01-12 19:00:53',10),
(13,'Lambang Sari','enak',2500.00,'6783af214c307.jpg','Jajanan','2025-01-12 19:01:37',10),
(14,'Kue Lumpur','enak',3500.00,'6783af4b36c1b.jpg','Jajanan','2025-01-12 19:02:19',10),
(15,'Soes Buah Premium','lembut dan bergizi',3500.00,'6783afb57a035.jpg','Jajanan','2025-01-12 19:04:05',10),
(16,'Puding Coklat Premium','rasa puding',200000.00,'6783aff2b4091.jpg','Kue Basah','2025-01-12 19:05:06',10),
(17,'kk','bvn',20000.00,'6783b2aa42252.jpg','Jajanan','2025-01-12 19:16:42',10),
(18,'Cheese mayo L','isi 8pcs',50000.00,'6783b8bc84b0f.jpg','Kue Basah','2025-01-12 19:42:36',9),
(19,'Cheese mayo XL','isi 15pcs',80000.00,'6783b8eb731db.jpg','Kue Basah','2025-01-12 19:43:23',10),
(20,'Brownies Cheese L','enak',65000.00,'6783b932db3fa.jpg','Roti','2025-01-12 19:44:34',10),
(21,'Brownies Cheese X','enak',130000.00,'6783b95cc9963.jpg','Roti','2025-01-12 19:45:16',10),
(24,'kue Jawa','asli pribumi',24000.00,'682af098501ec.png','Kue Kering','2025-05-19 15:49:28',0),
(25,'zaki','bqen',2000000.00,'693af36fb569b.jpg','Jajanan','2025-12-11 23:38:07',0),
(26,'arsad','enak',300000.00,'69f95858baaa9.jpg','Jajanan','2026-05-05 09:39:20',27);

/*Table structure for table `order_items` */

DROP TABLE IF EXISTS `order_items`;

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `kue_id` int(11) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `kue_id` (`kue_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`kue_id`) REFERENCES `kue` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `order_items` */

insert  into `order_items`(`id`,`order_id`,`kue_id`,`product_name`,`quantity`,`unit_price`,`subtotal`) values 
(1,1,26,'arsad',1,300000.00,300000.00),
(2,2,2,'Brownis Aneka Toping S',1,55000.00,55000.00),
(3,3,26,'arsad',1,300000.00,300000.00),
(4,4,18,'Cheese mayo L',1,50000.00,50000.00),
(5,5,11,'Banana Strudle L',1,30000.00,30000.00),
(6,6,2,'Brownis Aneka Toping S',1,55000.00,55000.00),
(7,6,9,'Bolu Tape Keju L',1,30000.00,30000.00),
(8,6,3,'Brownies Aneka Toping XL',1,100000.00,100000.00),
(9,7,11,'Banana Strudle L',1,30000.00,30000.00);

/*Table structure for table `orders` */

DROP TABLE IF EXISTS `orders`;

CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_code` varchar(20) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `customer_address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','diproses','dikirim','selesai','dibatalkan') DEFAULT 'pending',
  `payment_method` enum('transfer','cod','ewallet','qris') DEFAULT 'transfer',
  `payment_proof` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `customer_id` int(11) DEFAULT NULL,
  `delivery_type` enum('pickup','delivery') DEFAULT 'pickup',
  `distance_km` decimal(6,2) DEFAULT 0.00,
  `shipping_cost` int(11) DEFAULT 0,
  `customer_lat` decimal(10,8) DEFAULT NULL,
  `customer_lng` decimal(11,8) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_code` (`order_code`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `orders` */

insert  into `orders`(`id`,`order_code`,`customer_name`,`customer_phone`,`customer_address`,`notes`,`total_amount`,`status`,`payment_method`,`payment_proof`,`created_at`,`updated_at`,`customer_id`,`delivery_type`,`distance_km`,`shipping_cost`,`customer_lat`,`customer_lng`) values 
(1,'ORD-E97A06','Duta Satria sabil','094024452','way halim','cepet ya',300000.00,'selesai','cod',NULL,'2026-05-07 20:26:22','2026-05-07 20:28:47',NULL,'pickup',0.00,0,NULL,NULL),
(2,'ORD-3405F7','faris','09780807','hfshfis','wdhwhdw',55000.00,'selesai','qris',NULL,'2026-05-07 20:34:27','2026-05-12 07:44:13',NULL,'pickup',0.00,0,NULL,NULL),
(3,'ORD-0DBD7E','Duta Satria sabil','09780807','rere','',300000.00,'selesai','cod',NULL,'2026-05-10 14:20:00','2026-05-10 14:20:41',NULL,'pickup',0.00,0,NULL,NULL),
(4,'ORD-795006','Duta Satria Sabil','85832820449','way halim','',50000.00,'selesai','cod',NULL,'2026-05-11 13:48:23','2026-05-11 13:50:18',1,'pickup',0.00,0,NULL,NULL),
(5,'ORD-B97794','Duta Satria Sabil','85832820449','way halim','',30000.00,'selesai','cod',NULL,'2026-05-11 13:53:15','2026-05-12 07:33:33',1,'pickup',0.00,0,NULL,NULL),
(6,'ORD-520879','Duta Satria Sabil','85832820449','way halim','',185000.00,'selesai','cod',NULL,'2026-05-12 07:14:13','2026-05-12 07:33:20',1,'pickup',0.00,0,NULL,NULL),
(7,'ORD-73673C','faris','85832820449','jl pulau tabuan no.14a','',43500.00,'dikirim','cod',NULL,'2026-10-29 23:18:47','2026-10-29 23:20:54',4,'delivery',5.40,13500,-5.38454120,105.27773387);

/*Table structure for table `settings` */

DROP TABLE IF EXISTS `settings`;

CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=96 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `settings` */

insert  into `settings`(`id`,`setting_key`,`setting_value`,`updated_at`) values 
(1,'phone','08127909478','2025-01-15 14:43:19'),
(2,'whatsapp','08127909478','2025-01-15 14:43:19'),
(3,'email','warung.bunda.amanda@gmail.com','2025-01-24 09:12:17'),
(4,'address','Jl. Merbau No.33, Tj. Gading, Kec. Kedamaian, Kota Bandar Lampung, Lampung, kode pos 35128.','2025-01-24 09:12:17'),
(5,'maps_url','https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3971.945726773968!2d105.27703997498423!3d-5.425216994554081!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e40db2ef3611db3%3A0xb5ea5034e9994c2a!2sIdew%20bakery!5e0!3m2!1sid!2sid!4v1736926857016!5m2!1sid!2sid','2025-01-15 14:41:36'),
(6,'weekday_open','07:00','2025-01-24 08:53:55'),
(7,'weekday_close','17:00','2025-01-24 09:12:44'),
(8,'weekend_open','07:00','2025-01-24 09:12:44'),
(9,'weekend_close','17:00','2025-01-24 09:12:44'),
(10,'footer_text','© 2024 Katalog Kue. Semua hak cipta dilindungi.','2025-01-12 18:21:29'),
(11,'instagram','https://www.instagram.com/apridayaniidew/','2025-01-15 14:45:05'),
(12,'facebook','https://www.facebook.com/apridayaniidew.duta','2025-01-15 14:46:26'),
(49,'weekday_closed','0','2025-01-15 14:44:23'),
(50,'weekend_closed','0','2025-01-15 14:44:12'),
(89,'store_lat','-5.425217','2026-10-29 23:05:40'),
(90,'store_lng','105.277040','2026-10-29 23:05:40'),
(91,'base_shipping_cost','5000','2026-10-29 22:57:06'),
(92,'base_distance_km','2','2026-10-29 22:57:06'),
(93,'per_km_cost','2500','2026-10-29 22:57:06'),
(94,'max_delivery_distance','15','2026-10-29 22:57:06'),
(95,'free_shipping_min_order','0','2026-10-29 22:57:06');

/*Table structure for table `testimoni` */

DROP TABLE IF EXISTS `testimoni`;

CREATE TABLE `testimoni` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `rating` int(11) NOT NULL DEFAULT 5,
  `pesan` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `testimoni` */

insert  into `testimoni`(`id`,`nama`,`email`,`rating`,`pesan`,`status`,`created_at`) values 
(1,'Ahmad Bakery Lover','',4,'Kue nya sangat lezat dan pengiriman cepat! Sangat recommended.','approved','2026-05-05 09:28:57'),
(2,'Yudis','dtstrasbl@gmail.com',5,'mantap','approved','2026-05-07 10:23:39');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
