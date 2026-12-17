CREATE DATABASE IF NOT EXISTS fantasy_football CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fantasy_football;


CREATE TABLE korisnici (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    ime         VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    lozinka     VARCHAR(255) NOT NULL,
    naziv_momcadi VARCHAR(100) NOT NULL,
    uloga       ENUM('korisnik','admin') NOT NULL DEFAULT 'korisnik',
    ukupni_bodovi INT NOT NULL DEFAULT 0,
    tjedni_bodovi INT NOT NULL DEFAULT 0,
    kreiran     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE klubovi (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    naziv       VARCHAR(100) NOT NULL,
    zemlja      VARCHAR(100),
    logo_url    VARCHAR(255)
);

CREATE TABLE igraci (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    ime         VARCHAR(150) NOT NULL,
    pozicija    ENUM('GK','DEF','MID','FWD') NOT NULL,
    klub_id     INT NOT NULL,
    cijena      DECIMAL(5,1) NOT NULL DEFAULT 5.0,
    ukupni_bodovi INT NOT NULL DEFAULT 0,
    forma       DECIMAL(4,1) NOT NULL DEFAULT 0.0,
    golovi      INT NOT NULL DEFAULT 0,
    asistencije INT NOT NULL DEFAULT 0,
    odigrane_minute INT NOT NULL DEFAULT 0,
    ciste_mreze INT NOT NULL DEFAULT 0,
    dostupan    TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (klub_id) REFERENCES klubovi(id) ON DELETE RESTRICT
);

CREATE TABLE kola (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    naziv       VARCHAR(50) NOT NULL,
    datum_od    DATE,
    datum_do    DATE,
    aktivno     TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE utakmice (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    kolo_id     INT NOT NULL,
    domacin_id  INT NOT NULL,
    gost_id     INT NOT NULL,
    golovi_domacin TINYINT UNSIGNED,
    golovi_gost    TINYINT UNSIGNED,
    datum       DATETIME,
    status      ENUM('nadolazeca','odigrana') NOT NULL DEFAULT 'nadolazeca',
    FOREIGN KEY (kolo_id)     REFERENCES kola(id),
    FOREIGN KEY (domacin_id)  REFERENCES klubovi(id),
    FOREIGN KEY (gost_id)     REFERENCES klubovi(id)
);

CREATE TABLE nastupi (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    igrac_id        INT NOT NULL,
    utakmica_id     INT NOT NULL,
    odigrao_minute  INT NOT NULL DEFAULT 0,
    golovi          INT NOT NULL DEFAULT 0,
    asistencije     INT NOT NULL DEFAULT 0,
    cista_mreza     TINYINT(1) NOT NULL DEFAULT 0,
    zuti_karton     TINYINT(1) NOT NULL DEFAULT 0,
    crveni_karton   TINYINT(1) NOT NULL DEFAULT 0,
    bodovi          INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_igrac_utakmica (igrac_id, utakmica_id),
    FOREIGN KEY (igrac_id)    REFERENCES igraci(id),
    FOREIGN KEY (utakmica_id) REFERENCES utakmice(id)
);

CREATE TABLE momcadi (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    korisnik_id     INT NOT NULL UNIQUE,
    formacija       VARCHAR(10) NOT NULL DEFAULT '4-3-3',
    kapetan_id      INT,
    zam_kapetan_id  INT,
    vrijednost      DECIMAL(6,1) NOT NULL DEFAULT 0.0,
    FOREIGN KEY (korisnik_id)   REFERENCES korisnici(id) ON DELETE CASCADE,
    FOREIGN KEY (kapetan_id)    REFERENCES igraci(id) ON DELETE SET NULL,
    FOREIGN KEY (zam_kapetan_id) REFERENCES igraci(id) ON DELETE SET NULL
);

CREATE TABLE momcad_igraci (
    momcad_id   INT NOT NULL,
    igrac_id    INT NOT NULL,
    PRIMARY KEY (momcad_id, igrac_id),
    FOREIGN KEY (momcad_id) REFERENCES momcadi(id) ON DELETE CASCADE,
    FOREIGN KEY (igrac_id)  REFERENCES igraci(id) ON DELETE CASCADE
);

CREATE TABLE transferi (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    korisnik_id     INT NOT NULL,
    kolo_id         INT NOT NULL,
    prodani_igrac   INT NOT NULL,
    kupljeni_igrac  INT NOT NULL,
    oduzeti_bodovi  INT NOT NULL DEFAULT 0,
    kreiran         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (korisnik_id)   REFERENCES korisnici(id),
    FOREIGN KEY (kolo_id)       REFERENCES kola(id),
    FOREIGN KEY (prodani_igrac) REFERENCES igraci(id),
    FOREIGN KEY (kupljeni_igrac) REFERENCES igraci(id)
);

CREATE TABLE kolo_bodovi (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    korisnik_id     INT NOT NULL,
    kolo_id         INT NOT NULL,
    bodovi          INT NOT NULL DEFAULT 0,
    odbitak         INT NOT NULL DEFAULT 0,
    neto_bodovi     INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_korisnik_kolo (korisnik_id, kolo_id),
    FOREIGN KEY (korisnik_id) REFERENCES korisnici(id),
    FOREIGN KEY (kolo_id)     REFERENCES kola(id)
);

CREATE TABLE lige (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    naziv       VARCHAR(100) NOT NULL,
    kod         VARCHAR(10)  NOT NULL UNIQUE,
    vlasnik_id  INT NOT NULL,
    kreirana    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vlasnik_id) REFERENCES korisnici(id)
);

CREATE TABLE liga_clanovi (
    liga_id     INT NOT NULL,
    korisnik_id INT NOT NULL,
    pridruzio   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (liga_id, korisnik_id),
    FOREIGN KEY (liga_id)     REFERENCES lige(id) ON DELETE CASCADE,
    FOREIGN KEY (korisnik_id) REFERENCES korisnici(id) ON DELETE CASCADE
);

CREATE INDEX idx_igraci_pozicija   ON igraci(pozicija);
CREATE INDEX idx_igraci_klub       ON igraci(klub_id);
CREATE INDEX idx_nastupi_igrac     ON nastupi(igrac_id);
CREATE INDEX idx_nastupi_utakmica  ON nastupi(utakmica_id);
CREATE INDEX idx_transferi_kolo    ON transferi(kolo_id);
