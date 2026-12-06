CREATE DATABASE IF NOT EXISTS auto_serwis
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE auto_serwis;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW IF EXISTS widok_rezerwacje;
DROP PROCEDURE IF EXISTS sp_zloz_rezerwacje;
DROP TABLE IF EXISTS reset_hasla;
DROP TABLE IF EXISTS proby_logowania;
DROP TABLE IF EXISTS historia_statusow_rezerwacji;
DROP TABLE IF EXISTS rezerwacje;
DROP TABLE IF EXISTS dni_wolne_pracownikow;
DROP TABLE IF EXISTS przerwy_pracownikow;
DROP TABLE IF EXISTS dostepnosc_pracownikow;
DROP TABLE IF EXISTS uslugi_pracownikow;
DROP TABLE IF EXISTS pracownicy;
DROP TABLE IF EXISTS uslugi;
DROP TABLE IF EXISTS kategorie_uslug;
DROP TABLE IF EXISTS uzytkownicy;
DROP VIEW IF EXISTS widok_rezerwacje;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE uzytkownicy (
    id_uzytkownika INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    imie VARCHAR(50) NOT NULL,
    nazwisko VARCHAR(80) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    haslo VARCHAR(255) NOT NULL,
    telefon VARCHAR(20) NOT NULL,
    rola ENUM('klient', 'pracownik', 'administrator') NOT NULL DEFAULT 'klient',
    aktywny TINYINT(1) NOT NULL DEFAULT 1,
    data_utworzenia TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategorie_uslug (
    id_kategorii INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nazwa VARCHAR(100) NOT NULL,
    opis TEXT,
    aktywna TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE uslugi (
    id_uslugi INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_kategorii INT UNSIGNED NOT NULL,
    nazwa VARCHAR(150) NOT NULL,
    opis TEXT,
    czas_trwania_minuty SMALLINT UNSIGNED NOT NULL,
    cena DECIMAL(10,2) NOT NULL,
    aktywna TINYINT(1) NOT NULL DEFAULT 1,

    CONSTRAINT fk_uslugi_kategorie
        FOREIGN KEY (id_kategorii)
        REFERENCES kategorie_uslug(id_kategorii)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE pracownicy (
    id_pracownika INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_uzytkownika INT UNSIGNED NOT NULL UNIQUE,
    opis TEXT,
    aktywny TINYINT(1) NOT NULL DEFAULT 1,

    CONSTRAINT fk_pracownicy_uzytkownicy
        FOREIGN KEY (id_uzytkownika)
        REFERENCES uzytkownicy(id_uzytkownika)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE uslugi_pracownikow (
    id_pracownika INT UNSIGNED NOT NULL,
    id_uslugi INT UNSIGNED NOT NULL,

    PRIMARY KEY (id_pracownika, id_uslugi),

    CONSTRAINT fk_uslugi_pracownikow_pracownicy
        FOREIGN KEY (id_pracownika)
        REFERENCES pracownicy(id_pracownika)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_uslugi_pracownikow_uslugi
        FOREIGN KEY (id_uslugi)
        REFERENCES uslugi(id_uslugi)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE dostepnosc_pracownikow (
    id_dostepnosci INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pracownika INT UNSIGNED NOT NULL,
    dzien_tygodnia ENUM(
        'poniedzialek',
        'wtorek',
        'sroda',
        'czwartek',
        'piatek',
        'sobota',
        'niedziela'
    ) NOT NULL,
    godzina_rozpoczecia TIME NOT NULL,
    godzina_zakonczenia TIME NOT NULL,

    CONSTRAINT fk_dostepnosc_pracownicy
        FOREIGN KEY (id_pracownika)
        REFERENCES pracownicy(id_pracownika)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT chk_godziny_pracy
        CHECK (godzina_rozpoczecia < godzina_zakonczenia)
) ENGINE=InnoDB;
CREATE TABLE rezerwacje (
    id_rezerwacji INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_klienta INT UNSIGNED NOT NULL,
    id_pracownika INT UNSIGNED NOT NULL,
    id_uslugi INT UNSIGNED NOT NULL,
    data_rezerwacji DATE NOT NULL,
    godzina_rozpoczecia TIME NOT NULL,
    godzina_zakonczenia TIME NOT NULL,
    status ENUM(
        'oczekujaca',
        'potwierdzona',
        'zrealizowana',
        'anulowana'
    ) NOT NULL DEFAULT 'oczekujaca',
    komentarz TEXT,
    data_utworzenia TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_rezerwacje_pracownik_data (id_pracownika, data_rezerwacji),
    INDEX idx_rezerwacje_klient (id_klienta),
    INDEX idx_rezerwacje_status (status),

    CONSTRAINT fk_rezerwacje_klient
        FOREIGN KEY (id_klienta)
        REFERENCES uzytkownicy(id_uzytkownika)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_rezerwacje_pracownik
        FOREIGN KEY (id_pracownika)
        REFERENCES pracownicy(id_pracownika)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_rezerwacje_usluga
        FOREIGN KEY (id_uslugi)
        REFERENCES uslugi(id_uslugi)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_godziny_rezerwacji
        CHECK (godzina_rozpoczecia < godzina_zakonczenia)
) ENGINE=InnoDB;
CREATE TABLE historia_statusow_rezerwacji (
    id_historii INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_rezerwacji INT UNSIGNED NOT NULL,
    stary_status ENUM(
        'oczekujaca',
        'potwierdzona',
        'zrealizowana',
        'anulowana'
    ),
    nowy_status ENUM(
        'oczekujaca',
        'potwierdzona',
        'zrealizowana',
        'anulowana'
    ) NOT NULL,
    id_uzytkownika INT UNSIGNED NOT NULL,
    komentarz TEXT,
    data_zmiany TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_historia_rezerwacja
        FOREIGN KEY (id_rezerwacji)
        REFERENCES rezerwacje(id_rezerwacji)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_historia_uzytkownik
        FOREIGN KEY (id_uzytkownika)
        REFERENCES uzytkownicy(id_uzytkownika)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE dni_wolne_pracownikow (
    id_dnia_wolnego INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pracownika INT UNSIGNED NOT NULL,
    data_od DATE NOT NULL,
    data_do DATE NOT NULL,
    powod VARCHAR(255),
    data_dodania TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_dni_wolne_pracownik_data (id_pracownika, data_od),

    CONSTRAINT fk_dni_wolne_pracownicy
        FOREIGN KEY (id_pracownika)
        REFERENCES pracownicy(id_pracownika)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT chk_daty_dni_wolne
        CHECK (data_od <= data_do)
) ENGINE=InnoDB;
CREATE TABLE przerwy_pracownikow (
    id_przerwy INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pracownika INT UNSIGNED NOT NULL,
    dzien_tygodnia ENUM(
        'poniedzialek',
        'wtorek',
        'sroda',
        'czwartek',
        'piatek',
        'sobota',
        'niedziela'
    ) NOT NULL,
    godzina_rozpoczecia TIME NOT NULL,
    godzina_zakonczenia TIME NOT NULL,
    opis VARCHAR(255),

    UNIQUE (
        id_pracownika,
        dzien_tygodnia,
        godzina_rozpoczecia,
        godzina_zakonczenia
    ),

    CONSTRAINT fk_przerwy_pracownicy
        FOREIGN KEY (id_pracownika)
        REFERENCES pracownicy(id_pracownika)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT chk_godziny_przerwy
        CHECK (godzina_rozpoczecia < godzina_zakonczenia)
) ENGINE=InnoDB;
INSERT INTO kategorie_uslug (nazwa, opis, aktywna) VALUES
('Mechanika', 'Naprawy mechaniczne samochodow.', 1),
('Opony i kola', 'Wymiana opon oraz geometria kol.', 1),
('Diagnostyka', 'Diagnostyka komputerowa pojazdow.', 1),
('Klimatyzacja', 'Serwis i naprawa klimatyzacji.', 1);

INSERT INTO uzytkownicy (
    imie,
    nazwisko,
    email,
    haslo,
    telefon,
    rola,
    aktywny
) VALUES
(
    'Anna',
    'Nowak',
    'admin@autoservis.pl',
    '$2y$10$dBcedvDgVWiItHwLbUJhf.cj42VeTMvLvLNmf6e/T04thX7tHFvhm',
    '500600700',
    'administrator',
    1
),
(
    'Jan',
    'Kowalski',
    'jan.kowalski@autoservis.pl',
    '$2y$10$dBcedvDgVWiItHwLbUJhf.cj42VeTMvLvLNmf6e/T04thX7tHFvhm',
    '501601701',
    'pracownik',
    1
),
(
    'Piotr',
    'Wozniak',
    'piotr.wozniak@autoservis.pl',
    '$2y$10$dBcedvDgVWiItHwLbUJhf.cj42VeTMvLvLNmf6e/T04thX7tHFvhm',
    '502602702',
    'pracownik',
    1
),
(
    'Tomasz',
    'Zielinski',
    'tomasz.zielinski@autoservis.pl',
    '$2y$10$dBcedvDgVWiItHwLbUJhf.cj42VeTMvLvLNmf6e/T04thX7tHFvhm',
    '503603703',
    'pracownik',
    1
),
(
    'Marta',
    'Wisniewska',
    'marta.wisniewska@email.pl',
    '$2y$10$dBcedvDgVWiItHwLbUJhf.cj42VeTMvLvLNmf6e/T04thX7tHFvhm',
    '504604704',
    'klient',
    1
),
(
    'Adam',
    'Dabrowski',
    'adam.dabrowski@email.pl',
    '$2y$10$dBcedvDgVWiItHwLbUJhf.cj42VeTMvLvLNmf6e/T04thX7tHFvhm',
    '505605705',
    'klient',
    1
),
(
    'Karolina',
    'Maj',
    'karolina.maj@email.pl',
    '$2y$10$dBcedvDgVWiItHwLbUJhf.cj42VeTMvLvLNmf6e/T04thX7tHFvhm',
    '506606706',
    'klient',
    1
),
(
    'Michal',
    'Krawczyk',
    'michal.krawczyk@email.pl',
    '$2y$10$dBcedvDgVWiItHwLbUJhf.cj42VeTMvLvLNmf6e/T04thX7tHFvhm',
    '507607707',
    'klient',
    1
);
INSERT INTO uslugi (
    id_kategorii,
    nazwa,
    opis,
    czas_trwania_minuty,
    cena,
    aktywna
) VALUES
(1, 'Wymiana oleju', 'Wymiana oleju silnikowego oraz filtra oleju.', 60, 180.00, 1),
(1, 'Wymiana klockow hamulcowych', 'Wymiana przednich lub tylnych klockow hamulcowych.', 90, 350.00, 1),
(2, 'Wymiana opon', 'Wymiana kompletu czterech opon.', 60, 180.00, 1),
(2, 'Geometria kol', 'Ustawienie geometrii zawieszenia.', 90, 250.00, 1),
(3, 'Diagnostyka komputerowa', 'Odczyt bledow i kontrola elektroniki pojazdu.', 45, 150.00, 1),
(3, 'Kontrola komputerowa pojazdu', 'Rozszerzona kontrola systemow elektronicznych.', 60, 200.00, 1),
(4, 'Serwis klimatyzacji', 'Kontrola, odgrzybianie i uzupelnienie czynnika.', 60, 220.00, 1),
(4, 'Ozonowanie klimatyzacji', 'Ozonowanie wnetrza i ukladu klimatyzacji.', 30, 100.00, 1);

INSERT INTO pracownicy (
    id_uzytkownika,
    opis,
    aktywny
) VALUES
(2, 'Mechanik specjalizujacy sie w mechanice i diagnostyce.', 1),
(3, 'Mechanik specjalizujacy sie w oponach i geometrii kol.', 1),
(4, 'Mechanik specjalizujacy sie w klimatyzacji i elektronice.', 1);

INSERT INTO uslugi_pracownikow (
    id_pracownika,
    id_uslugi
) VALUES
(1, 1),
(1, 2),
(1, 5),
(2, 3),
(2, 4),
(3, 5),
(3, 6),
(3, 7),
(3, 8);
INSERT INTO dostepnosc_pracownikow (
    id_pracownika,
    dzien_tygodnia,
    godzina_rozpoczecia,
    godzina_zakonczenia
) VALUES
(1, 'poniedzialek', '08:00:00', '16:00:00'),
(1, 'wtorek', '08:00:00', '16:00:00'),
(1, 'sroda', '08:00:00', '16:00:00'),
(1, 'czwartek', '08:00:00', '16:00:00'),
(1, 'piatek', '08:00:00', '16:00:00'),

(2, 'poniedzialek', '08:00:00', '16:00:00'),
(2, 'wtorek', '08:00:00', '16:00:00'),
(2, 'sroda', '08:00:00', '16:00:00'),
(2, 'czwartek', '08:00:00', '16:00:00'),
(2, 'piatek', '08:00:00', '16:00:00'),

(3, 'poniedzialek', '09:00:00', '17:00:00'),
(3, 'wtorek', '09:00:00', '17:00:00'),
(3, 'sroda', '09:00:00', '17:00:00'),
(3, 'czwartek', '09:00:00', '17:00:00'),
(3, 'piatek', '09:00:00', '17:00:00');
INSERT INTO rezerwacje (
    id_klienta,
    id_pracownika,
    id_uslugi,
    data_rezerwacji,
    godzina_rozpoczecia,
    godzina_zakonczenia,
    status,
    komentarz
) VALUES
(
    5,
    1,
    1,
    '2026-11-02',
    '08:00:00',
    '09:00:00',
    'potwierdzona',
    'Wymiana oleju w samochodzie osobowym.'
),
(
    6,
    2,
    3,
    '2026-11-03',
    '10:00:00',
    '11:00:00',
    'oczekujaca',
    'Prosze o wymiane kompletu opon.'
),
(
    7,
    3,
    7,
    '2026-11-04',
    '13:00:00',
    '14:00:00',
    'potwierdzona',
    'Serwis klimatyzacji przed zima.'
),
(
    8,
    1,
    5,
    '2026-09-18',
    '14:00:00',
    '14:45:00',
    'zrealizowana',
    'Kontrola bledow silnika.'
),
(
    5,
    2,
    4,
    '2026-11-06',
    '09:00:00',
    '10:30:00',
    'anulowana',
    'Klient anulowal wizyte.'
);
INSERT INTO historia_statusow_rezerwacji (
    id_rezerwacji,
    stary_status,
    nowy_status,
    id_uzytkownika,
    komentarz
) VALUES
(1, NULL, 'oczekujaca', 5, 'Klient utworzyl rezerwacje.'),
(1, 'oczekujaca', 'potwierdzona', 1, 'Administrator potwierdzil rezerwacje.'),

(2, NULL, 'oczekujaca', 6, 'Klient utworzyl rezerwacje.'),

(3, NULL, 'oczekujaca', 7, 'Klient utworzyl rezerwacje.'),
(3, 'oczekujaca', 'potwierdzona', 1, 'Administrator potwierdzil rezerwacje.'),

(4, NULL, 'oczekujaca', 8, 'Klient utworzyl rezerwacje.'),
(4, 'oczekujaca', 'zrealizowana', 1, 'Wizyta zostala zrealizowana.'),

(5, NULL, 'oczekujaca', 5, 'Klient utworzyl rezerwacje.'),
(5, 'oczekujaca', 'anulowana', 5, 'Klient anulowal rezerwacje.');
INSERT INTO dni_wolne_pracownikow (
    id_pracownika,
    data_od,
    data_do,
    powod
) VALUES
(2, '2026-11-09', '2026-11-11', 'Urlop wypoczynkowy.'),
(3, '2026-12-24', '2026-12-24', 'Dzien wolny przed swietami.');

INSERT INTO przerwy_pracownikow (
    id_pracownika,
    dzien_tygodnia,
    godzina_rozpoczecia,
    godzina_zakonczenia,
    opis
) VALUES
(1, 'poniedzialek', '12:00:00', '12:30:00', 'Przerwa obiadowa.'),
(1, 'sroda', '12:00:00', '12:30:00', 'Przerwa obiadowa.'),

(2, 'wtorek', '11:30:00', '12:00:00', 'Przerwa obiadowa.'),
(2, 'czwartek', '11:30:00', '12:00:00', 'Przerwa obiadowa.'),

(3, 'poniedzialek', '13:00:00', '13:30:00', 'Przerwa obiadowa.'),
(3, 'piatek', '13:00:00', '13:30:00', 'Przerwa obiadowa.');
CREATE TABLE proby_logowania (
    id_proby INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    adres_ip VARCHAR(45) NOT NULL,
    data_proby TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_proby_email_ip_data (email, adres_ip, data_proby)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE reset_hasla (
    id_resetu INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_uzytkownika INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    wygasa DATETIME NOT NULL,
    uzyty TINYINT(1) NOT NULL DEFAULT 0,
    data_utworzenia TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reset_token (token_hash),
    CONSTRAINT fk_reset_uzytkownik
        FOREIGN KEY (id_uzytkownika)
        REFERENCES uzytkownicy(id_uzytkownika)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE VIEW widok_rezerwacje AS
SELECT
    r.id_rezerwacji,
    r.data_rezerwacji,
    r.godzina_rozpoczecia,
    r.godzina_zakonczenia,
    r.status,
    r.komentarz,
    CONCAT(k.imie, ' ', k.nazwisko) AS klient,
    k.email AS email_klienta,
    CONCAT(m.imie, ' ', m.nazwisko) AS mechanik,
    u.nazwa AS usluga,
    u.cena,
    kat.nazwa AS kategoria
FROM rezerwacje r
JOIN uzytkownicy k ON k.id_uzytkownika = r.id_klienta
JOIN pracownicy p ON p.id_pracownika = r.id_pracownika
JOIN uzytkownicy m ON m.id_uzytkownika = p.id_uzytkownika
JOIN uslugi u ON u.id_uslugi = r.id_uslugi
JOIN kategorie_uslug kat ON kat.id_kategorii = u.id_kategorii;

DELIMITER $$
CREATE TRIGGER trg_rezerwacje_zmiana_statusu
AFTER UPDATE ON rezerwacje
FOR EACH ROW
BEGIN
    IF OLD.status <> NEW.status THEN
        INSERT INTO historia_statusow_rezerwacji
            (id_rezerwacji, stary_status, nowy_status, id_uzytkownika, komentarz)
        VALUES
            (NEW.id_rezerwacji, OLD.status, NEW.status,
             COALESCE(@id_uzytkownika, NEW.id_klienta),
             'Zmiana statusu zapisana automatycznie.');
    END IF;
END$$
DELIMITER ;
DELIMITER $$
CREATE PROCEDURE sp_zloz_rezerwacje(
    IN p_id_klienta INT UNSIGNED,
    IN p_id_pracownika INT UNSIGNED,
    IN p_id_uslugi INT UNSIGNED,
    IN p_data DATE,
    IN p_godzina TIME,
    IN p_komentarz TEXT,
    OUT p_id_rezerwacji INT,
    OUT p_komunikat VARCHAR(255)
)
proc: BEGIN
    DECLARE v_czas SMALLINT UNSIGNED DEFAULT NULL;
    DECLARE v_koniec TIME;
    DECLARE v_dzien VARCHAR(20);
    DECLARE v_n INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_id_rezerwacji = NULL;
        SET p_komunikat = 'Blad bazy danych.';
    END;

    SET p_id_rezerwacji = NULL;

    IF p_data < CURDATE() THEN
        SET p_komunikat = 'Nie mozna rezerwowac terminu z przeszlosci.';
        LEAVE proc;
    END IF;

    SELECT czas_trwania_minuty INTO v_czas
    FROM uslugi WHERE id_uslugi = p_id_uslugi AND aktywna = 1;

    IF v_czas IS NULL THEN
        SET p_komunikat = 'Usluga nie istnieje.';
        LEAVE proc;
    END IF;

    SET v_koniec = ADDTIME(p_godzina, SEC_TO_TIME(v_czas * 60));
    SET v_dzien = ELT(WEEKDAY(p_data) + 1, 'poniedzialek', 'wtorek', 'sroda',
                      'czwartek', 'piatek', 'sobota', 'niedziela');

    START TRANSACTION;

    SELECT COUNT(*) INTO v_n FROM pracownicy
    WHERE id_pracownika = p_id_pracownika AND aktywny = 1 FOR UPDATE;
    IF v_n = 0 THEN
        ROLLBACK;
        SET p_komunikat = 'Mechanik nie istnieje.';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_n FROM uslugi_pracownikow
    WHERE id_pracownika = p_id_pracownika AND id_uslugi = p_id_uslugi;
    IF v_n = 0 THEN
        ROLLBACK;
        SET p_komunikat = 'Ten mechanik nie wykonuje tej uslugi.';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_n FROM dostepnosc_pracownikow
    WHERE id_pracownika = p_id_pracownika AND dzien_tygodnia = v_dzien
      AND godzina_rozpoczecia <= p_godzina AND godzina_zakonczenia >= v_koniec;
    IF v_n = 0 THEN
        ROLLBACK;
        SET p_komunikat = 'Mechanik nie pracuje w tym terminie.';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_n FROM dni_wolne_pracownikow
    WHERE id_pracownika = p_id_pracownika AND p_data BETWEEN data_od AND data_do;
    IF v_n > 0 THEN
        ROLLBACK;
        SET p_komunikat = 'Mechanik ma w tym dniu wolne.';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_n FROM przerwy_pracownikow
    WHERE id_pracownika = p_id_pracownika AND dzien_tygodnia = v_dzien
      AND godzina_rozpoczecia < v_koniec AND godzina_zakonczenia > p_godzina;
    IF v_n > 0 THEN
        ROLLBACK;
        SET p_komunikat = 'Termin pokrywa sie z przerwa mechanika.';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_n FROM rezerwacje
    WHERE id_pracownika = p_id_pracownika AND data_rezerwacji = p_data
      AND status <> 'anulowana'
      AND godzina_rozpoczecia < v_koniec AND godzina_zakonczenia > p_godzina;
    IF v_n > 0 THEN
        ROLLBACK;
        SET p_komunikat = 'Ten termin jest juz zajety.';
        LEAVE proc;
    END IF;

    INSERT INTO rezerwacje
        (id_klienta, id_pracownika, id_uslugi, data_rezerwacji,
         godzina_rozpoczecia, godzina_zakonczenia, status, komentarz)
    VALUES
        (p_id_klienta, p_id_pracownika, p_id_uslugi, p_data,
         p_godzina, v_koniec, 'oczekujaca', p_komentarz);

    SET p_id_rezerwacji = LAST_INSERT_ID();

    INSERT INTO historia_statusow_rezerwacji
        (id_rezerwacji, stary_status, nowy_status, id_uzytkownika, komentarz)
    VALUES
        (p_id_rezerwacji, NULL, 'oczekujaca', p_id_klienta, 'Klient utworzyl rezerwacje.');

    COMMIT;
    SET p_komunikat = 'OK';
END$$
DELIMITER ;