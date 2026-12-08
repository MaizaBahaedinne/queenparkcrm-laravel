<?php
/**
 * 🗄️ Queen Park — تحديثات قاعدة البيانات (Migrations)
 *
 * قبل: كل صفحة كانت تنفّذ CREATE TABLE / ALTER TABLE في كل زيارة (بطء + أخطاء صامتة).
 * الآن: كل التحديثات هنا، تُنفَّذ مرة واحدة فقط، ورقم آخر نسخة يُحفظ في جدول qp_schema_migrations.
 *
 * ➕ لإضافة تحديث جديد: أضف عنصراً جديداً في آخر qp_migrations() برقم أكبر. لا تعدّل نسخة قديمة نُفذت.
 */

function qp_migrations(): array {
    return [
        // ── v1: كل الهيكل الذي كان مبعثراً في الصفحات ─────────────────────────
        1 => [
            // المستخدمون (العمود الرسمي للاسم: nom)
            "CREATE TABLE IF NOT EXISTS utilisateurs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(100) NOT NULL,
                email VARCHAR(150) NOT NULL UNIQUE,
                mot_de_passe VARCHAR(255) NOT NULL,
                role VARCHAR(50) DEFAULT 'admin',
                autorisations TEXT DEFAULT NULL,
                photo VARCHAR(255) DEFAULT NULL,
                date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            'qp_migration_colonne_nom_utilisateurs',
            "ALTER TABLE utilisateurs ADD COLUMN IF NOT EXISTS autorisations TEXT DEFAULT NULL",
            "ALTER TABLE utilisateurs ADD COLUMN IF NOT EXISTS photo VARCHAR(255) DEFAULT NULL",

            // العمال
            "CREATE TABLE IF NOT EXISTS serveurs (id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(255) NOT NULL)",
            "ALTER TABLE serveurs ADD COLUMN IF NOT EXISTS photo VARCHAR(255) DEFAULT NULL",
            "ALTER TABLE serveurs ADD COLUMN IF NOT EXISTS type_employe VARCHAR(50) DEFAULT 'serveur'",
            "ALTER TABLE serveurs ADD COLUMN IF NOT EXISTS salaire DECIMAL(10,3) DEFAULT 0",
            "ALTER TABLE serveurs ADD COLUMN IF NOT EXISTS type_acces VARCHAR(50) DEFAULT 'affecte'",
            "ALTER TABLE serveurs ADD COLUMN IF NOT EXISTS avance DECIMAL(10,3) DEFAULT 0",
            "ALTER TABLE serveurs ADD COLUMN IF NOT EXISTS dernier_reset VARCHAR(20) DEFAULT ''",
            "ALTER TABLE serveurs ADD COLUMN IF NOT EXISTS derniere_avance_note VARCHAR(255) DEFAULT ''",

            // الحجوزات
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS statut VARCHAR(20) DEFAULT 'valide'",
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS ajoute_par VARCHAR(100) DEFAULT NULL",
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS date_limite DATE DEFAULT NULL",
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS annule_par VARCHAR(100) DEFAULT NULL",
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS source_client VARCHAR(255) DEFAULT NULL",
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS telephone3 VARCHAR(50) DEFAULT NULL",
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS wilaya VARCHAR(100) DEFAULT NULL",

            // المدفوعات
            "CREATE TABLE IF NOT EXISTS paiements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                id_reservation INT NOT NULL,
                type_service VARCHAR(50),
                montant DECIMAL(10,3) NOT NULL DEFAULT 0,
                recu_par VARCHAR(100),
                date_paiement TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",

            // الحرفاء
            "CREATE TABLE IF NOT EXISTS clients (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cin VARCHAR(50),
                date_delivrance DATE,
                nom VARCHAR(100) NOT NULL,
                prenom VARCHAR(100) NOT NULL,
                telephone VARCHAR(50) NOT NULL,
                telephone2 VARCHAR(50),
                adresse TEXT,
                date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",

            // فريق العمال، المستلزمات، التقييم، الأرشيف
            "CREATE TABLE IF NOT EXISTS reservation_serveurs (id_reservation INT, id_serveur INT, PRIMARY KEY (id_reservation, id_serveur))",
            "CREATE TABLE IF NOT EXISTS reservation_entrees (id INT AUTO_INCREMENT PRIMARY KEY, id_reservation INT, quantite VARCHAR(50), nature VARCHAR(255), moment VARCHAR(50))",
            "ALTER TABLE reservation_entrees ADD COLUMN IF NOT EXISTS ajoute_par VARCHAR(100) DEFAULT 'Admin'",
            "ALTER TABLE reservation_entrees ADD COLUMN IF NOT EXISTS date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
            "ALTER TABLE reservation_entrees ADD COLUMN IF NOT EXISTS quantite_restante VARCHAR(50) DEFAULT NULL",
            "ALTER TABLE reservation_entrees ADD COLUMN IF NOT EXISTS quantite_consommee VARCHAR(50) DEFAULT NULL",
            "CREATE TABLE IF NOT EXISTS reservation_satisfaction (id INT AUTO_INCREMENT PRIMARY KEY, id_reservation INT, niveau VARCHAR(50), remarque TEXT, ajoute_par VARCHAR(100), date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
            "ALTER TABLE reservation_satisfaction ADD COLUMN IF NOT EXISTS note_salle INT DEFAULT 0",
            "ALTER TABLE reservation_satisfaction ADD COLUMN IF NOT EXISTS note_service INT DEFAULT 0",
            "ALTER TABLE reservation_satisfaction ADD COLUMN IF NOT EXISTS nom_prenom_client VARCHAR(255)",
            "ALTER TABLE reservation_satisfaction ADD COLUMN IF NOT EXISTS nom_receptionnaire VARCHAR(255)",
            "ALTER TABLE reservation_satisfaction ADD COLUMN IF NOT EXISTS photo_client LONGTEXT",
            "ALTER TABLE reservation_satisfaction ADD COLUMN IF NOT EXISTS afficher_diaporama TINYINT(1) DEFAULT 0",
            "CREATE TABLE IF NOT EXISTS historique_modifications (id INT AUTO_INCREMENT PRIMARY KEY, id_reservation INT, modifie_par VARCHAR(100), action TEXT, date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
            "ALTER TABLE historique_modifications ADD COLUMN IF NOT EXISTS details_ancien TEXT DEFAULT NULL",
            "ALTER TABLE historique_modifications ADD COLUMN IF NOT EXISTS details_nouveau TEXT DEFAULT NULL",

            // الفنانون والأسعار
            "CREATE TABLE IF NOT EXISTS artistes (id INT AUTO_INCREMENT PRIMARY KEY, nom_artiste VARCHAR(255) NOT NULL, prix DECIMAL(10,3) NOT NULL DEFAULT 0, couleur VARCHAR(7) DEFAULT '#f59e0b') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS photographes (id INT AUTO_INCREMENT PRIMARY KEY, nom_pack VARCHAR(255) NOT NULL, prix DECIMAL(10,3) NOT NULL DEFAULT 0, couleur VARCHAR(7) DEFAULT '#64748b') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS chanteurs (id INT AUTO_INCREMENT PRIMARY KEY, nom_chanteur VARCHAR(255) NOT NULL, prix DECIMAL(10,3) NOT NULL DEFAULT 0, couleur VARCHAR(7) DEFAULT '#ec4899') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS tarifs_musiciens (id INT AUTO_INCREMENT PRIMARY KEY, nombre INT NOT NULL, prix DECIMAL(10,3) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "INSERT INTO tarifs_musiciens (nombre, prix)
                SELECT * FROM (SELECT 6 n, 2000 p UNION ALL SELECT 7, 2250 UNION ALL SELECT 8, 2500 UNION ALL SELECT 9, 2750
                               UNION ALL SELECT 10, 3000 UNION ALL SELECT 11, 3250 UNION ALL SELECT 12, 3500) d
                WHERE NOT EXISTS (SELECT 1 FROM tarifs_musiciens)",

            // الليموزين
            "CREATE TABLE IF NOT EXISTS depenses_limousine (
                id INT AUTO_INCREMENT PRIMARY KEY,
                categorie VARCHAR(50) NOT NULL DEFAULT 'Autre',
                montant DECIMAL(10,3) NOT NULL,
                description VARCHAR(255),
                date_depense DATE NOT NULL,
                ajoute_par VARCHAR(100),
                date_saisie TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "ALTER TABLE depenses_limousine ADD COLUMN IF NOT EXISTS categorie VARCHAR(50) DEFAULT 'Autre' AFTER id",
            "ALTER TABLE depenses_limousine ADD COLUMN IF NOT EXISTS date_saisie TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
            "CREATE TABLE IF NOT EXISTS lieux_sauvegardes (id INT AUTO_INCREMENT PRIMARY KEY, nom_lieu VARCHAR(255) NOT NULL, latitude DECIMAL(10, 8) NOT NULL, longitude DECIMAL(10, 8) NOT NULL, date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
            // تنظيف قديم كان يُنفَّذ في كل زيارة لـ voir_contrat.php
            "UPDATE lieux_sauvegardes SET nom_lieu = REPLACE(REPLACE(nom_lieu, '&amp;#039;', ''''), '&#039;', '''')",
        ],

        // ── v2: الصلاحيات تُدار من قاعدة البيانات وليس من أسماء/إيميلات مكتوبة في الكود ──
        2 => [
            // الحساب رقم 1 كان يأخذ كل الصلاحيات بالكود → نعطيه الدور super_admin
            "UPDATE utilisateurs SET role = 'super_admin' WHERE id = 1 AND role <> 'serveur'",
            // رئيس العمال كان يُعرف بوجود 'moez' في الاسم → نثبّته كـ 'permanent' (نفس الصلاحيات)
            "UPDATE serveurs SET type_acces = 'permanent' WHERE LOWER(nom) LIKE '%moez%' AND (type_acces IS NULL OR type_acces <> 'permanent')",
        ],

        // ── v3: سلامة البيانات (مفاتيح أجنبية، فهارس، ترميز موحد، تصحيح البيانات القديمة) ──
        3 => [
            // 1. ترميز موحد utf8mb4 (كانت reservations وحدها بـ utf8 القديم)
            "ALTER TABLE reservations CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci",

            // 2. service_id يخص القاعات فقط: للخدمات الأخرى NULL بدل 0
            "ALTER TABLE reservations MODIFY service_id INT(11) NULL DEFAULT NULL",
            "UPDATE reservations SET service_id = NULL WHERE type_service <> 'salle' AND service_id = 0",
            "UPDATE reservations SET id_contrat_salle = NULL WHERE id_contrat_salle = 0",

            // 3. نصوص حُفظت مشفّرة HTML (&#039; ...) → نص عادي (التشفير يكون عند العرض فقط)
            "UPDATE reservations SET source_client = REPLACE(REPLACE(REPLACE(source_client, '&#039;', ''''), '&quot;', '\"'), '&amp;', '&')
                WHERE source_client LIKE '%&#039;%' OR source_client LIKE '%&quot;%' OR source_client LIKE '%&amp;%'",

            // 4. مصدر الحريف: عمودان لنفس المعلومة → نجمعها في source_client (الذي تقرأه الإحصائيات)
            "UPDATE reservations SET source_client = source_connaissance
                WHERE (source_client IS NULL OR source_client = '') AND source_connaissance IS NOT NULL AND source_connaissance <> ''",

            // 5. العربون القديم المسجل في reservations.avance وغير موجود في paiements → نسجّله (المداخيل كانت ناقصة)
            "INSERT INTO paiements (id_reservation, type_service, montant, recu_par, date_paiement)
                SELECT r.id,
                       CASE r.type_service WHEN 'salle' THEN 'Salle' WHEN 'limousine' THEN 'Limousine' WHEN 'troupe' THEN 'Troupe Musicale'
                                           WHEN 'prestation' THEN 'Prestation' WHEN 'photographe' THEN 'Photographe' ELSE r.type_service END,
                       ROUND(r.avance - COALESCE(p.somme, 0), 3),
                       COALESCE(NULLIF(r.ajoute_par, ''), 'Création'),
                       r.date_creation
                FROM reservations r
                LEFT JOIN (SELECT id_reservation, SUM(montant) somme FROM paiements GROUP BY id_reservation) p ON p.id_reservation = r.id
                WHERE ROUND(r.avance - COALESCE(p.somme, 0), 3) > 0",

            // 6. حذف الروابط اليتيمة قبل إضافة المفاتيح الأجنبية
            "DELETE rs FROM reservation_serveurs rs LEFT JOIN serveurs s ON s.id = rs.id_serveur WHERE s.id IS NULL",
            "DELETE rs FROM reservation_serveurs rs LEFT JOIN reservations r ON r.id = rs.id_reservation WHERE r.id IS NULL",
            "DELETE e FROM reservation_entrees e LEFT JOIN reservations r ON r.id = e.id_reservation WHERE r.id IS NULL",
            "DELETE e FROM reservation_satisfaction e LEFT JOIN reservations r ON r.id = e.id_reservation WHERE r.id IS NULL",
            "DELETE h FROM historique_modifications h LEFT JOIN reservations r ON r.id = h.id_reservation WHERE r.id IS NULL",
            "UPDATE reservations r LEFT JOIN reservations m ON m.id = r.id_contrat_salle SET r.id_contrat_salle = NULL WHERE r.id_contrat_salle IS NOT NULL AND m.id IS NULL",
            // تقييم واحد فقط لكل حجز (نحتفظ بالأحدث)
            "DELETE a FROM reservation_satisfaction a JOIN reservation_satisfaction b ON a.id_reservation = b.id_reservation AND a.id < b.id",

            // 7. فهارس (السرعة)
            "CREATE INDEX IF NOT EXISTS idx_paiements_reservation ON paiements (id_reservation)",
            "CREATE INDEX IF NOT EXISTS idx_paiements_date ON paiements (date_paiement)",
            "CREATE INDEX IF NOT EXISTS idx_entrees_reservation ON reservation_entrees (id_reservation)",
            "CREATE INDEX IF NOT EXISTS idx_historique_reservation ON historique_modifications (id_reservation)",
            "CREATE INDEX IF NOT EXISTS idx_resa_serveurs_serveur ON reservation_serveurs (id_serveur)",
            "CREATE INDEX IF NOT EXISTS idx_serveurs_nom ON serveurs (nom)",
            "CREATE INDEX IF NOT EXISTS idx_clients_cin ON clients (cin)",
            "CREATE UNIQUE INDEX IF NOT EXISTS uq_satisfaction_reservation ON reservation_satisfaction (id_reservation)",

            // 8. مفاتيح أجنبية (تمنع البيانات اليتيمة مستقبلاً)
            "ALTER TABLE paiements MODIFY id_reservation INT(11) NOT NULL",
            "ALTER TABLE paiements ADD CONSTRAINT fk_paiements_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE RESTRICT ON UPDATE CASCADE",
            "ALTER TABLE reservation_serveurs ADD CONSTRAINT fk_resa_serveurs_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE CASCADE ON UPDATE CASCADE",
            "ALTER TABLE reservation_serveurs ADD CONSTRAINT fk_resa_serveurs_serveur FOREIGN KEY (id_serveur) REFERENCES serveurs (id) ON DELETE CASCADE ON UPDATE CASCADE",
            "ALTER TABLE reservation_entrees ADD CONSTRAINT fk_entrees_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE CASCADE ON UPDATE CASCADE",
            "ALTER TABLE reservation_satisfaction ADD CONSTRAINT fk_satisfaction_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE CASCADE ON UPDATE CASCADE",
            "ALTER TABLE historique_modifications ADD CONSTRAINT fk_historique_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE CASCADE ON UPDATE CASCADE",
            "ALTER TABLE reservations ADD CONSTRAINT fk_reservations_contrat_salle FOREIGN KEY (id_contrat_salle) REFERENCES reservations (id) ON DELETE SET NULL ON UPDATE CASCADE",

            // 9. لا دفعة بمبلغ صفر أو سالب
            "ALTER TABLE paiements ADD CONSTRAINT chk_paiements_montant CHECK (montant > 0)",

            // 10. ربط العامل بحسابه برقم الحساب (قبل: بالاسم فقط، فينقطع الربط إذا تغيّر الاسم)
            "ALTER TABLE serveurs ADD COLUMN IF NOT EXISTS id_utilisateur INT(11) NULL DEFAULT NULL",
            "UPDATE serveurs s JOIN utilisateurs u ON u.nom = s.nom AND u.role = 'serveur' SET s.id_utilisateur = u.id WHERE s.id_utilisateur IS NULL",
            "CREATE UNIQUE INDEX IF NOT EXISTS uq_serveurs_utilisateur ON serveurs (id_utilisateur)",
            "ALTER TABLE serveurs ADD CONSTRAINT fk_serveurs_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs (id) ON DELETE SET NULL ON UPDATE CASCADE",
        ],

        // ── v4: إشعارات WhatsApp (الحرفاء + الفنانين/المصورين/الفرقة/الليموزين) ──
        4 => [
            // أرقام مقدمي الخدمات (لكل فنان، مغني، وباقة تصوير)
            "ALTER TABLE artistes ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) DEFAULT NULL",
            "ALTER TABLE chanteurs ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) DEFAULT NULL",
            "ALTER TABLE photographes ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) DEFAULT NULL",
            // الفرقة والسيارة ليس لهما جدول: نحفظ رقم المسؤول هنا (بالاسم كما يُحفظ في الحجز)
            "CREATE TABLE IF NOT EXISTS contacts_prestataires (
                id INT AUTO_INCREMENT PRIMARY KEY,
                type VARCHAR(20) NOT NULL,
                nom VARCHAR(255) NOT NULL,
                telephone VARCHAR(20) DEFAULT NULL,
                UNIQUE KEY uq_contact (type, nom)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "INSERT IGNORE INTO contacts_prestataires (type, nom) VALUES ('troupe', 'Troupe Lahmedi'), ('limousine', 'Porsche Cayenne Limousine')",

            // إعدادات عامة (مفتاح / قيمة)
            "CREATE TABLE IF NOT EXISTS parametres (cle VARCHAR(100) PRIMARY KEY, valeur TEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            // تاريخ تشغيل الإشعارات: لا نرسل رسائل "عقد جديد / دفعة" للعقود والدفعات القديمة
            "INSERT IGNORE INTO parametres (cle, valeur) VALUES ('notif_debut', NOW())",
            "INSERT IGNORE INTO parametres (cle, valeur) SELECT 'notif_paiement_min_id', COALESCE(MAX(id), 0) FROM paiements",

            // صف الرسائل (كل رسالة مرة واحدة فقط بفضل المفتاح cle)
            "CREATE TABLE IF NOT EXISTS whatsapp_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cle VARCHAR(190) NOT NULL,
                type VARCHAR(50) NOT NULL,
                id_reservation INT(11) NULL,
                destinataire VARCHAR(255) NULL,
                source VARCHAR(60) NULL,
                telephone VARCHAR(20) NULL,
                telephone_brut VARCHAR(50) NULL,
                message TEXT NOT NULL,
                statut VARCHAR(20) NOT NULL DEFAULT 'en_attente',
                erreur TEXT NULL,
                tentatives INT NOT NULL DEFAULT 0,
                envoye_par VARCHAR(100) NULL,
                date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                date_envoi DATETIME NULL,
                UNIQUE KEY uq_wa_cle (cle),
                KEY idx_wa_statut (statut),
                KEY idx_wa_reservation (id_reservation),
                CONSTRAINT fk_wa_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // آخر ما أُرسل لكل مقدم خدمة (لاكتشاف التعديل والإلغاء)
            "CREATE TABLE IF NOT EXISTS whatsapp_presta_etat (
                id_reservation INT(11) NOT NULL,
                contact VARCHAR(60) NOT NULL,
                empreinte CHAR(32) NOT NULL,
                annule TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (id_reservation, contact),
                CONSTRAINT fk_wa_etat_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // نصوص الرسائل (قابلة للتعديل من صفحة WhatsApp)
            "CREATE TABLE IF NOT EXISTS whatsapp_modeles (
                code VARCHAR(50) PRIMARY KEY,
                titre VARCHAR(150) NOT NULL,
                texte TEXT NOT NULL,
                actif TINYINT(1) NOT NULL DEFAULT 1,
                template_meta VARCHAR(100) NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            'qp_migration_modeles_whatsapp',
        ],

        // ── v5: إشعارات الإدارة (صاحب الشركة، المسيرين...) حسب نوع الخدمة ونوع العملية ──
        5 => [
            "CREATE TABLE IF NOT EXISTS whatsapp_admins (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(150) NOT NULL,
                telephone VARCHAR(20) NULL,
                services VARCHAR(255) NOT NULL DEFAULT '',
                evenements VARCHAR(100) NOT NULL DEFAULT '',
                actif TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            // المثالان المطلوبان (الرقم يُضاف من صفحة WhatsApp > Administration)
            "INSERT INTO whatsapp_admins (nom, services, evenements)
                SELECT * FROM (SELECT 'Propriétaire' n, 'salle' s, 'paiement' e
                               UNION ALL SELECT 'Haythem', 'limousine,troupe,photographe,prestation', 'contrat,paiement') d
                WHERE NOT EXISTS (SELECT 1 FROM whatsapp_admins)",
            'qp_migration_modeles_whatsapp_admin',
        ],

        // ── v6: رسالة واحدة لكل رقم في نفس العملية (مثلاً نفس الرقم للحريف وللإدارة) ──
        6 => [
            "ALTER TABLE whatsapp_messages ADD COLUMN IF NOT EXISTS groupe VARCHAR(100) NULL DEFAULT NULL",
            "CREATE INDEX IF NOT EXISTS idx_wa_groupe_tel ON whatsapp_messages (groupe, telephone)",
        ],

        // ── v7: رقم WhatsApp للحريف (تونس أو الخارج) بالصيغة الدولية +XXXXXXXX ──
        7 => [
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS whatsapp VARCHAR(20) NULL DEFAULT NULL AFTER telephone3",
        ],

        // ── v8: فضاء الحريف (حساب لكل عقد + رسائل الحريف) ──
        8 => [
            "CREATE TABLE IF NOT EXISTS clients_comptes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                id_reservation INT(11) NOT NULL,
                identifiant VARCHAR(80) NOT NULL,
                mot_de_passe VARCHAR(255) NOT NULL,
                doit_changer TINYINT(1) NOT NULL DEFAULT 1,
                actif TINYINT(1) NOT NULL DEFAULT 1,
                tentatives INT NOT NULL DEFAULT 0,
                bloque_jusqu DATETIME NULL,
                derniere_connexion DATETIME NULL,
                date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_cc_identifiant (identifiant),
                UNIQUE KEY uq_cc_reservation (id_reservation),
                CONSTRAINT fk_cc_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS clients_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                id_reservation INT(11) NOT NULL,
                message TEXT NOT NULL,
                date_message TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                lu TINYINT(1) NOT NULL DEFAULT 0,
                reponse TEXT NULL,
                repondu_par VARCHAR(100) NULL,
                date_reponse DATETIME NULL,
                KEY idx_cm_lu (lu),
                CONSTRAINT fk_cm_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "INSERT IGNORE INTO parametres (cle, valeur) VALUES ('url_espace_client', 'http://localhost/queen-park-v2/espace_client/')",
            'qp_migration_modeles_espace_client',
        ],

        // ── v9: رسالة الدفعة تعرض سعر الخدمة المعنية (وليس مجموع العقد) ──
        9 => [
            'qp_migration_modele_paiement_service',
        ],

        // ── v10: ترتيب يدوي للفنانين والمغنين وباقات التصوير (نفس الترتيب في كل الصفحات) ──
        10 => [
            "ALTER TABLE artistes ADD COLUMN IF NOT EXISTS ordre INT NOT NULL DEFAULT 0",
            "ALTER TABLE chanteurs ADD COLUMN IF NOT EXISTS ordre INT NOT NULL DEFAULT 0",
            "ALTER TABLE photographes ADD COLUMN IF NOT EXISTS ordre INT NOT NULL DEFAULT 0",
            'qp_migration_ordre_catalogues',
        ],

        // ── v11: historique des salaires du personnel, un enregistrement par cycle de paie (du 06 au 05) ──
        11 => [
            "CREATE TABLE IF NOT EXISTS salaires_mois (
                cycle CHAR(7) NOT NULL COMMENT 'YYYY-MM = cycle qui commence le 06 de ce mois',
                id_employe INT NOT NULL,
                nom VARCHAR(255) NOT NULL DEFAULT '',
                salaire DECIMAL(10,3) NOT NULL DEFAULT 0,
                maj TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (cycle, id_employe)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ],

        // ── v12: ⚡ index pour la synchro WhatsApp et les statistiques (reste rapide quand les données grandissent) ──
        12 => [
            "ALTER TABLE whatsapp_messages ADD INDEX IF NOT EXISTS idx_wa_statut_source (statut, source)",
            "ALTER TABLE reservations ADD INDEX IF NOT EXISTS idx_resa_creation (date_creation)",
            "ALTER TABLE reservations ADD INDEX IF NOT EXISTS idx_resa_service_date (type_service, date_reservation)",
        ],

        // ── v13: 📞 téléphones « numéro (à qui) » : 20 caractères coupaient le nom (ex. "22 123 456 (Le marié") ──
        13 => [
            "ALTER TABLE reservations MODIFY telephone VARCHAR(100) NULL DEFAULT NULL",
            "ALTER TABLE reservations MODIFY telephone2 VARCHAR(100) NULL DEFAULT NULL",
            "ALTER TABLE reservations MODIFY telephone3 VARCHAR(100) NULL DEFAULT NULL",
            "ALTER TABLE clients MODIFY telephone VARCHAR(100) NOT NULL",
            "ALTER TABLE clients MODIFY telephone2 VARCHAR(100) NULL DEFAULT NULL",
            "ALTER TABLE whatsapp_messages MODIFY telephone_brut VARCHAR(100) NULL DEFAULT NULL",
        ],

        // ── v14: 📎 photos / vidéos jointes aux messages de l'espace client (fichier original gardé tel quel) ──
        14 => [
            "CREATE TABLE IF NOT EXISTS clients_messages_fichiers (
                id INT AUTO_INCREMENT PRIMARY KEY,
                id_reservation INT NOT NULL,
                id_message INT NULL,
                jeton CHAR(32) NOT NULL,
                nom_original VARCHAR(255) NOT NULL,
                fichier VARCHAR(100) NOT NULL COMMENT 'nom du fichier sur le disque (uploads/messages_clients/...)',
                apercu VARCHAR(100) NULL COMMENT 'petite image JPEG pour l''affichage (photo seulement)',
                type ENUM('photo', 'video') NOT NULL,
                mime VARCHAR(100) NOT NULL DEFAULT '',
                taille BIGINT NOT NULL DEFAULT 0,
                recu BIGINT NOT NULL DEFAULT 0,
                duree DECIMAL(8,2) NULL,
                statut ENUM('en_cours', 'pret', 'lie') NOT NULL DEFAULT 'en_cours',
                date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_cmf_jeton (jeton),
                KEY idx_cmf_message (id_message),
                KEY idx_cmf_resa_statut (id_reservation, statut),
                CONSTRAINT fk_cmf_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        ],

        // ── v15: 💬 messages clients : « vu par … », et demande importante à rappeler le jour de l'événement ──
        15 => [
            'qp_migration_messages_suivi',
        ],

        // ── v16: 💬 vraie discussion client ↔ Queen Park (nos messages aussi), sans WhatsApp ──
        16 => [
            'qp_migration_discussion',
        ],

        // ── v17: ✅ message important réglé (« C'est bon ») : par qui et quand ──
        17 => [
            'qp_migration_message_regle',
        ],

        // ── v18: ⭐ avis des mariés (espace client, après la soirée) — séparé de l'évaluation de la décharge ──
        18 => [
            "CREATE TABLE IF NOT EXISTS clients_avis (
                id_reservation INT NOT NULL PRIMARY KEY,
                note_salle TINYINT NOT NULL,
                note_service TINYINT NOT NULL,
                reclamation TEXT NULL,
                date_avis DATETIME NOT NULL,
                CONSTRAINT fk_avis_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        ],

        // ── v19: 🚗 message du jour J au chauffeur (points du trajet avec liens Maps) ──
        19 => [
            "INSERT IGNORE INTO whatsapp_modeles (code, titre, texte) VALUES ('limo_jour', 'Chauffeur : trajet du jour',
             'Bonjour {presta},\n🚗 Trajet d''aujourd''hui {date} à {heure}\n💑 {maries}\n\n{trajet}')",
        ],

        // ── v20: 🌙 vœux des fêtes (Ramadan, Aïd, Mouled, jours de l'an) ──
        20 => [
            'qp_migration_modeles_fetes',
        ],

        // ── v21: 👷 ce que fait chaque employé (serveur, cuisinier, sécurité…) ──
        21 => [
            "ALTER TABLE serveurs ADD COLUMN IF NOT EXISTS poste VARCHAR(100) NULL DEFAULT NULL",
        ],

        // ── v22: 🏛️ salle fermée (ex. Laylina) : gardée pour l'historique, plus proposée pour un nouveau contrat ──
        22 => [
            "ALTER TABLE salles ADD COLUMN IF NOT EXISTS active TINYINT(1) NOT NULL DEFAULT 1",
        ],

        // ── v23: 🖼️ photo de chaque artiste (prestation) et chanteur (troupe), petite image dans uploads/artistes ──
        23 => [
            "ALTER TABLE artistes ADD COLUMN IF NOT EXISTS photo VARCHAR(120) NULL DEFAULT NULL",
            "ALTER TABLE chanteurs ADD COLUMN IF NOT EXISTS photo VARCHAR(120) NULL DEFAULT NULL",
        ],

        // 🔢 numéro affiché : une suite pour les salles, une suite par service (comme l'ancienne application)
        24 => [
            "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS numero INT NULL DEFAULT NULL AFTER id, ADD INDEX IF NOT EXISTS idx_type_numero (type_service, numero)",
            "UPDATE reservations SET numero = id WHERE numero IS NULL",
            "DROP TRIGGER IF EXISTS reservations_numero",
            "CREATE TRIGGER reservations_numero BEFORE INSERT ON reservations FOR EACH ROW
                SET NEW.numero = IFNULL(NEW.numero, (SELECT COALESCE(MAX(r.numero), 0) + 1 FROM reservations r WHERE r.type_service = NEW.type_service))",
        ],

        // 📱 Messages téléphone (SMS) : même file que WhatsApp, envoyés par le fournisseur SMS
        25 => [
            "CREATE TABLE IF NOT EXISTS sms_messages (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                cle VARCHAR(190) NOT NULL,
                type VARCHAR(50) NOT NULL,
                id_reservation INT NULL DEFAULT NULL,
                destinataire VARCHAR(255) NULL DEFAULT NULL,
                source VARCHAR(60) NULL DEFAULT NULL,
                telephone VARCHAR(20) NULL DEFAULT NULL,
                telephone_brut VARCHAR(100) NULL DEFAULT NULL,
                message TEXT NOT NULL,
                statut VARCHAR(20) NOT NULL DEFAULT 'en_attente',
                erreur TEXT NULL DEFAULT NULL,
                tentatives INT NOT NULL DEFAULT 0,
                envoye_par VARCHAR(100) NULL DEFAULT NULL,
                date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                date_envoi DATETIME NULL DEFAULT NULL,
                UNIQUE KEY uq_sms_cle (cle),
                KEY idx_sms_statut (statut),
                KEY idx_sms_reservation (id_reservation),
                CONSTRAINT fk_sms_reservation FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        ],

        // 📝 message WhatsApp au client quand une pré-réservation est enregistrée
        26 => [
            "INSERT IGNORE INTO whatsapp_modeles (code, titre, texte, actif) VALUES ('pre_contrat_nouveau', 'Client : pré-réservation',
                'Bonjour {client},
Votre pré-réservation chez Queen Park est bien enregistrée.
🏛️ Salle : {salle}
📅 Date : {date}
🕗 Heure : {heure}
✨ Options : {options}
💰 Prix : {total} TND
⏳ Date limite de paiement (مهلة الدفع) : {date_limite}
Après cette date, la salle sera libérée.
Queen Park', 1)",
        ],

        // 🔎 QA #11 : journal des recherches par numéro d'identité (qui, quand, quel numéro)
        27 => [
            "CREATE TABLE IF NOT EXISTS cin_recherches (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_utilisateur INT NOT NULL,
                utilisateur VARCHAR(150) NULL DEFAULT NULL,
                cin VARCHAR(20) NOT NULL,
                trouve TINYINT(1) NOT NULL DEFAULT 0,
                ip VARCHAR(45) NULL DEFAULT NULL,
                date_recherche TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_cin_user_date (id_utilisateur, date_recherche)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        ],
    ];
}

/** 🌙 Textes des vœux (modifiables dans whatsapp.php > Fêtes) */
function qp_migration_modeles_fetes(PDO $conn): void {
    $stmt = $conn->prepare("INSERT IGNORE INTO whatsapp_modeles (code, titre, texte) VALUES (?, ?, ?)");
    foreach ([
        ['fete_ramadan', 'Fête : Ramadan', "Bonjour {client},\n🌙 رمضان مبارك، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite un bon mois de Ramadan, à vous et à votre famille."],
        ['fete_aid_fitr', 'Fête : Aïd el-Fitr', "Bonjour {client},\n🎉 عيدكم مبارك، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite un joyeux Aïd el-Fitr, à vous et à votre famille."],
        ['fete_aid_adha', 'Fête : Aïd el-Adha', "Bonjour {client},\n🐑 عيد أضحى مبارك، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite un joyeux Aïd el-Adha, à vous et à votre famille."],
        ['fete_an_hegirien', 'Fête : Nouvel an hégirien', "Bonjour {client},\n🕌 سنة هجرية مباركة، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite une bonne année hégirienne."],
        ['fete_mouled', 'Fête : Mouled', "Bonjour {client},\n🕯️ مولد نبوي شريف مبارك، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite un bon Mouled, à vous et à votre famille."],
        ['fete_an_nouveau', 'Fête : Nouvel an', "Bonjour {client},\n🎆 سنة سعيدة، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite une bonne et heureuse année, à vous et à votre famille."],
    ] as $m) $stmt->execute($m);
}

/** النصوص الافتراضية لرسائل WhatsApp ({...} تُعوَّض تلقائياً) */
function qp_migration_modeles_whatsapp(PDO $conn): void {
    $modeles = [
        ['contrat_nouveau', 'Client : nouveau contrat',
         "Bonjour {client},\nMerci pour votre confiance ! Votre contrat Queen Park est bien enregistré.\n📅 Date : {date}\n🏛️ {service}\n💰 Total : {total} TND | Avance : {avance} TND | Reste : {reste} TND\nQueen Park"],
        ['paiement_recu', 'Client : paiement reçu',
         "Bonjour {client},\nNous confirmons la réception de votre paiement de {montant} TND ({service}).\n✅ Total payé : {avance} TND | Reste : {reste} TND\nMerci ! Queen Park"],
        ['rappel_reste', 'Client : rappel du reste (30 jours avant)',
         "Bonjour {client},\nVotre événement du {date} approche (J-{jours}).\nIl reste {reste} TND à régler. Merci de passer pour finaliser le paiement.\nQueen Park"],
        ['presta_nouveau', 'Prestataire : nouvelle réservation',
         "Bonjour {presta},\nNouvelle réservation Queen Park :\n📅 {date} à {heure}\n💑 {maries}\n📍 {lieu}\n{details}"],
        ['presta_modif', 'Prestataire : modification',
         "Bonjour {presta},\n⚠️ Modification de la réservation Queen Park :\n📅 {date} à {heure}\n💑 {maries}\n📍 {lieu}\n{details}"],
        ['presta_annul', 'Prestataire : annulation',
         "Bonjour {presta},\n❌ La réservation Queen Park du {date} ({maries}) est annulée."],
        ['presta_rappel', 'Prestataire : rappel J-1',
         "Bonjour {presta},\n⏰ Rappel : demain {date} à {heure}\n💑 {maries}\n📍 {lieu}\n{details}"],
    ];
    $stmt = $conn->prepare("INSERT IGNORE INTO whatsapp_modeles (code, titre, texte) VALUES (?, ?, ?)");
    foreach ($modeles as $m) {
        $stmt->execute($m);
    }
}

/** نصوص رسائل الإدارة */
function qp_migration_modeles_whatsapp_admin(PDO $conn): void {
    $stmt = $conn->prepare("INSERT IGNORE INTO whatsapp_modeles (code, titre, texte) VALUES (?, ?, ?)");
    $stmt->execute(['admin_contrat', 'Administration : nouveau contrat',
        "📢 Nouveau contrat : {service}\n👤 Par : {par}\n🕒 Enregistré le : {date_operation}\n📅 Date de l'événement : {date}\n💑 {maries} (client : {client})\n💰 Prix : {total} TND | Avance : {avance} TND | Reste : {reste} TND"]);
    $stmt->execute(['admin_paiement', 'Administration : paiement reçu',
        "💵 Paiement reçu : {service}\n💰 Montant : {montant} TND\n👤 Reçu par : {par}\n🕒 Le : {date_operation}\n📅 Date de l'événement : {date}\n💑 {maries} (client : {client})\n📊 Total payé : {avance} TND | Reste : {reste} TND"]);
}

/** نصوص رسائل فضاء الحريف ({acces} = الرابط + المعرّف + كلمة السر) */
function qp_migration_modeles_espace_client(PDO $conn): void {
    // رسالة العقد: نضيف {acces} فقط إذا لم يغيّر المستخدم النص الافتراضي
    $ancien = "Bonjour {client},\nMerci pour votre confiance ! Votre contrat Queen Park est bien enregistré.\n📅 Date : {date}\n🏛️ {service}\n💰 Total : {total} TND | Avance : {avance} TND | Reste : {reste} TND\nQueen Park";
    $nouveau = "Bonjour {client},\nMerci pour votre confiance ! Votre contrat Queen Park est bien enregistré.\n📅 Date : {date}\n🏛️ {service}\n💰 Total : {total} TND | Avance : {avance} TND | Reste : {reste} TND\n{acces}\nQueen Park";
    $conn->prepare("UPDATE whatsapp_modeles SET texte = ? WHERE code = 'contrat_nouveau' AND texte = ?")->execute([$nouveau, $ancien]);

    $stmt = $conn->prepare("INSERT IGNORE INTO whatsapp_modeles (code, titre, texte) VALUES (?, ?, ?)");
    $stmt->execute(['acces_client', 'Client : accès à l\'espace client',
        "Bonjour {client},\nVoici vos accès à votre espace client Queen Park (contrat, paiements, messages) :\n{acces}\nQueen Park"]);
    $stmt->execute(['client_reponse', 'Client : réponse à son message',
        "Bonjour {client},\nQueen Park a répondu à votre message :\n\n{texte}\n\n🔐 Votre espace : {lien}"]);
    $stmt->execute(['admin_message_client', 'Administration : message d\'un client',
        "💬 Nouveau message client\n💑 {maries} (contrat #{contrat}, le {date})\n👤 {client}\n\n{texte}"]);
}

/**
 * 💬 clients_messages : vu_par / date_vu / important / note_rappel / important_par.
 * Ajout « instantané » (sans recopier la table) ; et le texte WhatsApp du rappel du jour J.
 */
function qp_migration_messages_suivi(PDO $conn): void {
    $existe = array_column($conn->query("SHOW COLUMNS FROM clients_messages")->fetchAll(PDO::FETCH_ASSOC), 'Field');
    $a_ajouter = array_filter([
        'vu_par'        => "ADD COLUMN vu_par VARCHAR(100) NULL DEFAULT NULL",
        'date_vu'       => "ADD COLUMN date_vu DATETIME NULL DEFAULT NULL",
        'important'     => "ADD COLUMN important TINYINT(1) NOT NULL DEFAULT 0",
        'note_rappel'   => "ADD COLUMN note_rappel VARCHAR(255) NULL DEFAULT NULL",
        'important_par' => "ADD COLUMN important_par VARCHAR(100) NULL DEFAULT NULL",
    ], fn($k) => !in_array($k, $existe, true), ARRAY_FILTER_USE_KEY);
    if ($a_ajouter) {
        $sql = "ALTER TABLE clients_messages " . implode(', ', $a_ajouter);
        try { $conn->exec($sql . ", ALGORITHM=INSTANT"); }     // pas de recopie de la table
        catch (PDOException $e) { $conn->exec($sql); }        // petite table : recopie acceptable si INSTANT impossible
    }
    $conn->prepare("INSERT IGNORE INTO whatsapp_modeles (code, titre, texte) VALUES (?, ?, ?)")->execute(['admin_rappel_demande',
        "Administration : rappel d'une demande client (jour J)",
        "📌 Rappel — demande du client pour AUJOURD'HUI\n💑 {maries} (contrat #{contrat}, le {date})\n👤 {client}\n\n{texte}{note}"]);
}

/** ✅ clients_messages : regle_par / date_regle (ajout instantané, sans recopier la table) */
function qp_migration_message_regle(PDO $conn): void {
    $existe = array_column($conn->query("SHOW COLUMNS FROM clients_messages")->fetchAll(PDO::FETCH_ASSOC), 'Field');
    if (!in_array('regle_par', $existe, true)) $conn->exec("ALTER TABLE clients_messages ADD COLUMN regle_par VARCHAR(100) NULL DEFAULT NULL, ALGORITHM=INSTANT");
    if (!in_array('date_regle', $existe, true)) $conn->exec("ALTER TABLE clients_messages ADD COLUMN date_regle DATETIME NULL DEFAULT NULL, ALGORITHM=INSTANT");
}

/**
 * 💬 clients_messages devient une discussion : auteur ('client' ou 'admin'), auteur_nom (compte Queen Park),
 * date_vu_client (le client a vu notre message). Ajout instantané (sans recopier la table).
 */
function qp_migration_discussion(PDO $conn): void {
    $existe = array_column($conn->query("SHOW COLUMNS FROM clients_messages")->fetchAll(PDO::FETCH_ASSOC), 'Field');
    $a_ajouter = array_filter([
        'auteur'         => "ADD COLUMN auteur ENUM('client', 'admin') NOT NULL DEFAULT 'client'",
        'auteur_nom'     => "ADD COLUMN auteur_nom VARCHAR(100) NULL DEFAULT NULL",
        'date_vu_client' => "ADD COLUMN date_vu_client DATETIME NULL DEFAULT NULL",
    ], fn($k) => !in_array($k, $existe, true), ARRAY_FILTER_USE_KEY);
    if ($a_ajouter) {
        $sql = "ALTER TABLE clients_messages " . implode(', ', $a_ajouter);
        try { $conn->exec($sql . ", ALGORITHM=INSTANT"); }
        catch (PDOException $e) { $conn->exec($sql); }
    }
}

/** رسالة "paiement reçu": نضيف سعر الخدمة (فقط إذا لم يغيّر المستخدم النص الافتراضي) */
function qp_migration_modele_paiement_service(PDO $conn): void {
    $ancien = "Bonjour {client},\nNous confirmons la réception de votre paiement de {montant} TND ({service}).\n✅ Total payé : {avance} TND | Reste : {reste} TND\nMerci ! Queen Park";
    $nouveau = "Bonjour {client},\nNous confirmons la réception de votre paiement de {montant} TND ({service}).\n💰 Prix {service} : {total} TND\n✅ Payé : {avance} TND | Reste : {reste} TND\nMerci ! Queen Park";
    $conn->prepare("UPDATE whatsapp_modeles SET texte = ? WHERE code = 'paiement_recu' AND texte = ?")->execute([$nouveau, $ancien]);
}

/** الترتيب الأولي = الترتيب الحالي في صفحة Tarifs (حسب السعر) */
function qp_migration_ordre_catalogues(PDO $conn): void {
    foreach (['artistes', 'chanteurs', 'photographes'] as $table) {
        $ids = $conn->query("SELECT id FROM `$table` ORDER BY prix ASC, id ASC")->fetchAll(PDO::FETCH_COLUMN);
        $upd = $conn->prepare("UPDATE `$table` SET ordre = ? WHERE id = ?");
        foreach ($ids as $i => $id) $upd->execute([($i + 1) * 10, $id]);
    }
}

/** يوحّد عمود اسم المستخدم: nom_complet (قديم) → nom */
function qp_migration_colonne_nom_utilisateurs(PDO $conn): void {
    $cols = [];
    foreach ($conn->query("SHOW COLUMNS FROM utilisateurs")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $cols[$c['Field']] = $c;
    }
    if (!isset($cols['nom']) && isset($cols['nom_complet'])) {
        $conn->exec("ALTER TABLE utilisateurs CHANGE nom_complet nom VARCHAR(100) NOT NULL");
    } elseif (!isset($cols['nom'])) {
        $conn->exec("ALTER TABLE utilisateurs ADD COLUMN nom VARCHAR(100) NOT NULL DEFAULT ''");
    } elseif (isset($cols['nom_complet'])) {
        $conn->exec("UPDATE utilisateurs SET nom = nom_complet WHERE (nom IS NULL OR nom = '') AND nom_complet IS NOT NULL");
        if ($cols['nom_complet']['Null'] === 'NO') {
            $conn->exec("ALTER TABLE utilisateurs MODIFY nom_complet VARCHAR(100) NULL DEFAULT NULL");
        }
    }
}

/**
 * ينفّذ التحديثات الناقصة فقط. التكلفة العادية: استعلام SELECT صغير واحد في كل طلب.
 * يرجع رقم آخر نسخة مطبقة.
 */
function qp_run_migrations(PDO $conn): int {
    $migrations = qp_migrations();
    $derniere = (int)max(array_keys($migrations));

    try {
        $actuelle = (int)$conn->query("SELECT COALESCE(MAX(version), 0) FROM qp_schema_migrations")->fetchColumn();
        if ($actuelle >= $derniere) return $actuelle;
    } catch (PDOException $e) {
        $conn->exec("CREATE TABLE IF NOT EXISTS qp_schema_migrations (version INT PRIMARY KEY, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        $actuelle = 0;
    }

    // 🔒 قفل حتى لا ينفّذ طلبان نفس التحديث في نفس الوقت
    if ((int)$conn->query("SELECT GET_LOCK('qp_migrations', 15)")->fetchColumn() !== 1) {
        return $actuelle;
    }
    try {
        $actuelle = (int)$conn->query("SELECT COALESCE(MAX(version), 0) FROM qp_schema_migrations")->fetchColumn();
        foreach ($migrations as $version => $etapes) {
            if ($version <= $actuelle) continue;
            foreach ($etapes as $etape) {
                try {
                    if (is_string($etape) && function_exists($etape) && strpos($etape, ' ') === false) {
                        $etape($conn);
                    } else {
                        $conn->exec($etape);
                    }
                } catch (PDOException $e) {
                    // نسجّل الخطأ ونواصل (نفس سلوك الكود القديم، لكن بدون إخفاء الخطأ)
                    error_log("Queen Park migration v$version: " . $e->getMessage());
                }
            }
            $conn->prepare("INSERT INTO qp_schema_migrations (version) VALUES (?)")->execute([$version]);
            $actuelle = $version;
        }
    } finally {
        $conn->query("SELECT RELEASE_LOCK('qp_migrations')");
    }
    return $actuelle;
}
