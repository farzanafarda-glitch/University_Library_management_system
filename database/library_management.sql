-- ============================================================
-- University Library Management Database System
-- CSE 303 Lab - Mini Project (Tasks 1-5)
-- Complete schema + sample data + triggers + indexes + users
-- ============================================================

CREATE DATABASE IF NOT EXISTS library_management_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_management_system;

-- ------------------------------------------------------------
-- TASK 1 & 2: Core tables with domains, keys and constraints
-- ------------------------------------------------------------

CREATE TABLE Publisher (
    Publisher_ID    INT AUTO_INCREMENT PRIMARY KEY,
    Publisher_Name  VARCHAR(150) NOT NULL,
    Address         VARCHAR(255),
    Contact_Number  VARCHAR(20),
    Website         VARCHAR(255),
    CONSTRAINT uq_publisher_name UNIQUE (Publisher_Name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Author (
    Author_ID       INT AUTO_INCREMENT PRIMARY KEY,
    Full_Name       VARCHAR(150) NOT NULL,
    Nationality     VARCHAR(100),
    Date_of_Birth   DATE,
    Biography       TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Member (
    Member_ID         INT AUTO_INCREMENT PRIMARY KEY,
    Full_Name         VARCHAR(150) NOT NULL,
    Email             VARCHAR(150) NOT NULL,
    Phone_Number      VARCHAR(20),
    Membership_Type   VARCHAR(20) NOT NULL,
    Registration_Date DATE NOT NULL,
    Membership_Status VARCHAR(20) NOT NULL DEFAULT 'Active',
    CONSTRAINT uq_member_email UNIQUE (Email),
    CONSTRAINT chk_member_type CHECK (Membership_Type IN ('Student','Faculty')),
    CONSTRAINT chk_member_status CHECK (Membership_Status IN ('Active','Inactive'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Book (
    Book_ID             INT AUTO_INCREMENT PRIMARY KEY,
    Title               VARCHAR(200) NOT NULL,
    ISBN                VARCHAR(20) NOT NULL,
    Publication_Year    INT,
    Category            VARCHAR(100),
    Edition             VARCHAR(50),
    Availability_Status VARCHAR(20) NOT NULL DEFAULT 'Available',
    Publisher_ID        INT NOT NULL,
    CONSTRAINT uq_book_isbn UNIQUE (ISBN),
    CONSTRAINT fk_book_publisher FOREIGN KEY (Publisher_ID) REFERENCES Publisher(Publisher_ID),
    CONSTRAINT chk_book_status CHECK (Availability_Status IN ('Available','Unavailable')),
    CONSTRAINT chk_book_year CHECK (Publication_Year BETWEEN 1450 AND 2100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Book_Author (
    Book_ID   INT NOT NULL,
    Author_ID INT NOT NULL,
    PRIMARY KEY (Book_ID, Author_ID),
    CONSTRAINT fk_ba_book FOREIGN KEY (Book_ID) REFERENCES Book(Book_ID) ON DELETE CASCADE,
    CONSTRAINT fk_ba_author FOREIGN KEY (Author_ID) REFERENCES Author(Author_ID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Borrowing (
    Borrowing_ID INT AUTO_INCREMENT PRIMARY KEY,
    Member_ID    INT NOT NULL,
    Book_ID      INT NOT NULL,
    Issue_Date   DATE NOT NULL,
    Due_Date     DATE NOT NULL,
    Return_Date  DATE NULL,
    Fine_Amount  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT fk_borrow_member FOREIGN KEY (Member_ID) REFERENCES Member(Member_ID),
    CONSTRAINT fk_borrow_book FOREIGN KEY (Book_ID) REFERENCES Book(Book_ID),
    CONSTRAINT chk_borrow_dates CHECK (Due_Date >= Issue_Date),
    CONSTRAINT chk_borrow_fine CHECK (Fine_Amount >= 0),
    CONSTRAINT chk_return_date CHECK (Return_Date IS NULL OR Return_Date >= Issue_Date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Reservation (
    Reservation_ID     INT AUTO_INCREMENT PRIMARY KEY,
    Member_ID          INT NOT NULL,
    Book_ID            INT NOT NULL,
    Reservation_Date   DATE NOT NULL,
    Expiry_Date        DATE NOT NULL,
    Reservation_Status VARCHAR(20) NOT NULL,
    CONSTRAINT fk_res_member FOREIGN KEY (Member_ID) REFERENCES Member(Member_ID),
    CONSTRAINT fk_res_book FOREIGN KEY (Book_ID) REFERENCES Book(Book_ID),
    CONSTRAINT chk_res_dates CHECK (Expiry_Date >= Reservation_Date),
    CONSTRAINT chk_res_status CHECK (Reservation_Status IN ('Pending','Fulfilled','Cancelled','Expired'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Fine (
    Fine_ID         INT AUTO_INCREMENT PRIMARY KEY,
    Borrowing_ID    INT NOT NULL,
    Fine_Amount     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    Payment_Date    DATE NULL,
    Payment_Status  VARCHAR(20) NOT NULL DEFAULT 'Unpaid',
    Overdue_Days    INT NOT NULL DEFAULT 0,
    Daily_Fine_Rate DECIMAL(10,2) NOT NULL DEFAULT 5.00,
    CONSTRAINT uq_fine_borrowing UNIQUE (Borrowing_ID),
    CONSTRAINT fk_fine_borrow FOREIGN KEY (Borrowing_ID) REFERENCES Borrowing(Borrowing_ID) ON DELETE CASCADE,
    CONSTRAINT chk_fine_status CHECK (Payment_Status IN ('Paid','Unpaid')),
    CONSTRAINT chk_fine_values CHECK (Fine_Amount >= 0 AND Overdue_Days >= 0 AND Daily_Fine_Rate >= 0),
    CONSTRAINT chk_fine_payment CHECK (Payment_Status <> 'Paid' OR Payment_Date IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Reservation_Log (
    Log_ID             BIGINT AUTO_INCREMENT PRIMARY KEY,
    Reservation_ID     INT NOT NULL,
    Member_ID          INT NOT NULL,
    Book_ID            INT NOT NULL,
    Reservation_Date   DATE NOT NULL,
    Expiry_Date        DATE NOT NULL,
    Reservation_Status VARCHAR(20) NOT NULL,
    Deleted_At         DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Application login accounts (password hashes generated with password_hash)
CREATE TABLE app_users (
    User_ID      INT AUTO_INCREMENT PRIMARY KEY,
    Username     VARCHAR(50) NOT NULL,
    Email        VARCHAR(150) NOT NULL,
    Password_Hash VARCHAR(255) NOT NULL,
    Full_Name    VARCHAR(150) NOT NULL,
    Role         VARCHAR(20) NOT NULL,
    Member_ID    INT NULL,
    Status       VARCHAR(20) NOT NULL DEFAULT 'Active',
    Last_Login   DATETIME NULL,
    Created_At   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_app_username UNIQUE (Username),
    CONSTRAINT uq_app_email UNIQUE (Email),
    CONSTRAINT chk_app_role CHECK (Role IN ('Admin','Librarian','Member'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TASK 5: Indexes on frequently searched columns
-- ------------------------------------------------------------
CREATE INDEX idx_book_title ON Book(Title);
CREATE INDEX idx_book_year ON Book(Publication_Year);
CREATE INDEX idx_book_publisher ON Book(Publisher_ID);
CREATE INDEX idx_book_availability ON Book(Availability_Status);
CREATE INDEX idx_member_name ON Member(Full_Name);
CREATE INDEX idx_borrowing_member ON Borrowing(Member_ID);
CREATE INDEX idx_borrowing_dates ON Borrowing(Issue_Date, Due_Date);
CREATE INDEX idx_borrowing_return ON Borrowing(Return_Date);
CREATE INDEX idx_reservation_status ON Reservation(Reservation_Status);
CREATE INDEX idx_fine_status ON Fine(Payment_Status);

-- ------------------------------------------------------------
-- Sample data (inserted before triggers so demo borrowings work)
-- ------------------------------------------------------------

INSERT INTO Publisher (Publisher_ID, Publisher_Name, Address, Contact_Number, Website) VALUES
 (1,'Pearson Education','London UK','+44-20-7010-2000','https://www.pearson.com'),
 (2,'Oxford University Press','Oxford UK','+44-1865-353535','https://global.oup.com'),
 (3,'Tech Publications','Dhaka Bangladesh','+880-2-9110001','https://techpub.example.edu'),
 (4,'Academic Press','New York USA','+1-212-633-1000','https://academicpress.example.edu'),
 (5,'Smart Learning','Chittagong Bangladesh','+880-31-650001','https://smartlearning.example.edu');

INSERT INTO Author (Author_ID, Full_Name, Nationality, Date_of_Birth, Biography) VALUES
 (1,'Andrew S. Tanenbaum','Dutch-American','1944-03-16','Computer science author and professor.'),
 (2,'Abraham Silberschatz','American','1950-01-01','Database and operating systems author.'),
 (3,'A. Rahman','Bangladeshi','1970-05-12','Database systems researcher.'),
 (4,'S. Ahmed','Bangladeshi','1975-08-20','Software engineering researcher.'),
 (5,'M. Hasan','Bangladeshi','1968-02-14','Data structures and algorithms author.'),
 (6,'R. Ahmed','Bangladeshi','1980-11-03','Networking and security researcher.'),
 (7,'T. Islam','Bangladeshi','1982-07-25','Artificial intelligence researcher.'),
 (8,'N. Hossain','Bangladeshi','1985-09-17','Machine learning researcher.');

INSERT INTO Member (Member_ID, Full_Name, Email, Phone_Number, Membership_Type, Registration_Date, Membership_Status) VALUES
 (1,'Md. Rahim Uddin','rahim@example.edu','01710000001','Student','2025-01-10','Active'),
 (2,'Nusrat Jahan','nusrat@example.edu','01710000002','Student','2025-02-12','Active'),
 (3,'Arif Khan','arif@example.edu','01710000003','Faculty','2024-09-01','Active'),
 (4,'Fahim Ahmed','fahim@example.edu','01710000004','Student','2025-03-18','Active'),
 (5,'Nila Sultana','nila@example.edu','01710000005','Student','2025-04-22','Active'),
 (6,'Dr. S. Karim','skarim@example.edu','01710000006','Faculty','2023-07-15','Active'),
 (7,'Md. Imran Hossain','imran@example.edu','01710000007','Student','2026-01-05','Inactive');

INSERT INTO Book (Book_ID, Title, ISBN, Publication_Year, Category, Edition, Availability_Status, Publisher_ID) VALUES
 (1,'Database System Concepts','9780078022159',2020,'Database','7th','Unavailable',1),
 (2,'Modern Operating Systems','9780133591620',2022,'Operating Systems','4th','Available',1),
 (3,'Database Systems','9780078022166',2019,'Database','3rd','Unavailable',3),
 (4,'Data Structures','9780133591637',2021,'Data Structures','2nd','Unavailable',4),
 (5,'Computer Networks','9780133591644',2018,'Networks','5th','Available',3),
 (6,'Artificial Intelligence','9780133591651',2023,'Artificial Intelligence','1st','Unavailable',5),
 (7,'Machine Learning','9780133591668',2024,'Artificial Intelligence','2nd','Available',5),
 (8,'Software Engineering','9780133591675',2017,'Software Engineering','6th','Unavailable',2),
 (9,'Web Programming','9780133591682',2021,'Web Development','3rd','Available',4),
 (10,'Cloud Computing','9780133591699',2022,'Cloud Computing','1st','Available',3),
 (11,'Cyber Security','9780133591705',2020,'Security','2nd','Available',2),
 (12,'Data Mining','9780133591712',2019,'Database','1st','Available',3),
 (13,'Distributed Systems','9780133591729',2016,'Networks','4th','Available',1);

INSERT INTO Book_Author (Book_ID, Author_ID) VALUES
 (1,2),(1,3),(2,1),(3,3),(3,4),(4,5),(4,6),(5,1),(5,6),
 (6,7),(6,8),(7,7),(8,4),(9,4),(10,5),(11,6),(12,2),(13,1);

INSERT INTO Borrowing (Borrowing_ID, Member_ID, Book_ID, Issue_Date, Due_Date, Return_Date, Fine_Amount) VALUES
 (101,1,1,'2026-11-01','2026-11-15',NULL,0.00),
 (102,2,2,'2026-10-01','2026-10-15','2026-10-20',25.00),
 (103,4,6,'2026-11-05','2026-11-19',NULL,0.00),
 (104,3,4,'2026-11-10','2026-11-24',NULL,0.00),
 (105,5,3,'2026-10-20','2026-11-03','2026-11-08',30.00),
 (106,6,8,'2026-09-15','2026-09-29','2026-10-05',30.00),
 (107,1,5,'2026-11-20','2026-12-04',NULL,0.00),
 (108,2,9,'2026-10-05','2026-10-19','2026-10-19',0.00);

INSERT INTO Reservation (Reservation_ID, Member_ID, Book_ID, Reservation_Date, Expiry_Date, Reservation_Status) VALUES
 (301,2,1,'2026-11-10','2026-11-17','Pending'),
 (302,5,6,'2026-11-12','2026-11-19','Pending'),
 (303,4,3,'2026-10-01','2026-10-08','Expired'),
 (304,1,4,'2026-11-25','2026-12-02','Pending'),
 (305,3,10,'2026-11-28','2026-12-05','Fulfilled');

INSERT INTO Fine (Fine_ID, Borrowing_ID, Fine_Amount, Payment_Date, Payment_Status, Overdue_Days, Daily_Fine_Rate) VALUES
 (501,102,25.00,'2026-10-21','Paid',5,5.00),
 (502,105,30.00,'2026-11-09','Paid',6,5.00),
 (503,106,30.00,NULL,'Unpaid',6,5.00),
 (504,104,15.00,NULL,'Unpaid',3,5.00),
 (505,101,0.00,NULL,'Unpaid',0,5.00);

INSERT INTO app_users (User_ID, Username, Email, Password_Hash, Full_Name, Role, Member_ID, Status) VALUES
 (1,'admin','admin@unilibrary.test','$2y$10$uolDK5ogCKI4GSC.iwtyne6PaRaEyt0OAGr7RQrBjBa6Zgg387LjC','System Administrator','Admin',NULL,'Active'),
 (2,'librarian','librarian@unilibrary.test','$2y$10$I1ols6pKL3Y7nRXJy/fMW.QcCLUag5Lq4Uq0h2XmQh/oiaurzEcxC','Head Librarian','Librarian',NULL,'Active'),
 (3,'student','student@unilibrary.test','$2y$10$bYs1r5hIcTv8oAy68PYyD.bNvVl8/eNUd44qyueNSdi0W0WkNoYFq','Md. Rahim Uddin','Member',1,'Active');

-- ------------------------------------------------------------
-- TASK 2: Triggers
-- ------------------------------------------------------------
DELIMITER //

-- (a) Prevent borrowing a book that is marked Unavailable
CREATE TRIGGER trg_check_book_availability
BEFORE INSERT ON Borrowing
FOR EACH ROW
BEGIN
    DECLARE current_status VARCHAR(20);
    SELECT Availability_Status INTO current_status FROM Book WHERE Book_ID = NEW.Book_ID;
    IF current_status = 'Unavailable' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This book is currently unavailable.';
    END IF;
END//

-- (b) & (c) Recalculate fine whenever overdue days or daily rate changes
CREATE TRIGGER trg_calculate_fine_before_update
BEFORE UPDATE ON Fine
FOR EACH ROW
BEGIN
    SET NEW.Fine_Amount = NEW.Overdue_Days * NEW.Daily_Fine_Rate;
END//

CREATE TRIGGER trg_calculate_fine_before_insert
BEFORE INSERT ON Fine
FOR EACH ROW
BEGIN
    SET NEW.Fine_Amount = NEW.Overdue_Days * NEW.Daily_Fine_Rate;
END//

-- (d) Archive deleted reservations into Reservation_Log
CREATE TRIGGER trg_save_deleted_reservation
AFTER DELETE ON Reservation
FOR EACH ROW
BEGIN
    INSERT INTO Reservation_Log
        (Reservation_ID, Member_ID, Book_ID, Reservation_Date, Expiry_Date, Reservation_Status, Deleted_At)
    VALUES
        (OLD.Reservation_ID, OLD.Member_ID, OLD.Book_ID, OLD.Reservation_Date,
         OLD.Expiry_Date, OLD.Reservation_Status, NOW());
END//

-- Bonus: keep Book.Availability_Status in sync with borrowing activity
CREATE TRIGGER trg_book_unavailable_on_borrow
AFTER INSERT ON Borrowing
FOR EACH ROW
BEGIN
    UPDATE Book SET Availability_Status = 'Unavailable' WHERE Book_ID = NEW.Book_ID;
END//

CREATE TRIGGER trg_book_available_on_return
AFTER UPDATE ON Borrowing
FOR EACH ROW
BEGIN
    IF NEW.Return_Date IS NOT NULL AND OLD.Return_Date IS NULL THEN
        UPDATE Book SET Availability_Status = 'Available' WHERE Book_ID = NEW.Book_ID;
    END IF;
END//

DELIMITER ;

-- ------------------------------------------------------------
-- TASK 2: User access control (MySQL accounts + privileges)
-- ------------------------------------------------------------
CREATE USER IF NOT EXISTS 'lib_admin'@'localhost' IDENTIFIED BY 'Admin@123';
CREATE USER IF NOT EXISTS 'lib_librarian'@'localhost' IDENTIFIED BY 'Librarian@123';
CREATE USER IF NOT EXISTS 'lib_member'@'localhost' IDENTIFIED BY 'Member@123';

GRANT ALL PRIVILEGES ON library_management_system.* TO 'lib_admin'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON library_management_system.* TO 'lib_librarian'@'localhost';
GRANT SELECT ON library_management_system.Book TO 'lib_member'@'localhost';
GRANT SELECT ON library_management_system.Author TO 'lib_member'@'localhost';
GRANT SELECT ON library_management_system.Publisher TO 'lib_member'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON library_management_system.Reservation TO 'lib_member'@'localhost';
GRANT SELECT ON library_management_system.Borrowing TO 'lib_member'@'localhost';
GRANT SELECT ON library_management_system.Fine TO 'lib_member'@'localhost';
FLUSH PRIVILEGES;
