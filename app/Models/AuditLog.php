<?php

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class AuditLog extends Model
{
    protected string $table = 'audit_logs';

    public const MODULES = [
        'auth' => 'Connexions',
        'users' => 'Utilisateurs et accès',
        'employees' => 'Employés',
        'contracts' => 'Contrats',
        'attendance' => 'Présences',
        'leaves' => 'Congés',
        'medical' => 'Prises en charge',
        'trainings' => 'Formations',
        'payroll' => 'Paie',
        'declarations' => 'Déclarations',
        'organization' => 'Organisation',
        'reports' => 'Rapports',
    ];

    /** action => [libelle, module, couleur du badge] */
    public const ACTIONS = [
        'login_success' => ['Connexion réussie', 'auth', 'green'],
        'login_failed' => ['Échec de connexion', 'auth', 'red'],
        'logout' => ['Déconnexion', 'auth', 'gray'],
        'user_created' => ['Compte créé', 'users', 'green'],
        'user_updated' => ['Compte modifié', 'users', 'blue'],
        'user_status_changed' => ['Statut du compte modifié', 'users', 'orange'],
        'user_password_reset' => ['Mot de passe réinitialisé', 'users', 'orange'],
        'user_deleted' => ['Compte supprimé', 'users', 'red'],
        'permission_delegation_updated' => ['Délégation modifiée', 'users', 'orange'],
        'user_permissions_updated' => ['Permissions modifiées', 'users', 'orange'],
        'employee_created' => ['Employé créé', 'employees', 'green'],
        'employee_updated' => ['Employé modifié', 'employees', 'blue'],
        'employee_archived' => ['Employé archivé', 'employees', 'red'],
        'employee_document_uploaded' => ['Document employé ajouté', 'employees', 'blue'],
        'contract_created' => ['Contrat créé', 'contracts', 'green'],
        'contract_updated' => ['Contrat modifié', 'contracts', 'blue'],
        'contract_renewed' => ['Contrat renouvelé', 'contracts', 'green'],
        'contracts_expired' => ['Contrats échus expirés', 'contracts', 'orange'],
        'contract_pdf_generated' => ['PDF de contrat généré', 'contracts', 'gray'],
        'contract_signed_uploaded' => ['Contrat signé ajouté', 'contracts', 'blue'],
        'attendance_bulk_saved' => ['Présences enregistrées', 'attendance', 'blue'],
        'attendance_check_in' => ['Pointage d’entrée', 'attendance', 'green'],
        'attendance_check_out' => ['Pointage de sortie', 'attendance', 'gray'],
        'attendance_absent_marked' => ['Absence marquée', 'attendance', 'orange'],
        'attendance_day_closed' => ['Journée clôturée', 'attendance', 'orange'],
        'attendance_day_locked' => ['Journée verrouillée', 'attendance', 'red'],
        'attendance_day_open' => ['Journée rouverte', 'attendance', 'orange'],
        'attendance_monthly_report_exported' => ['Rapport de présence exporté', 'attendance', 'gray'],
        'leave_requested' => ['Congé demandé', 'leaves', 'blue'],
        'leave_manager_approved' => ['Congé validé (manager)', 'leaves', 'green'],
        'leave_hr_approved' => ['Congé validé (RH)', 'leaves', 'green'],
        'leave_rejected' => ['Congé refusé', 'leaves', 'red'],
        'leave_type_created' => ['Type de congé créé', 'leaves', 'green'],
        'medical_request_created' => ['Demande médicale créée', 'medical', 'blue'],
        'medical_request_approved' => ['Bon médical émis', 'medical', 'green'],
        'medical_request_rejected' => ['Demande médicale refusée', 'medical', 'red'],
        'medical_claim_validated' => ['Facture médicale liquidée', 'medical', 'green'],
        'medical_claim_paid' => ['Facture médicale payée', 'medical', 'green'],
        'medical_dependent_saved' => ['Ayant droit enregistré', 'medical', 'blue'],
        'medical_provider_saved' => ['Prestataire enregistré', 'medical', 'blue'],
        'medical_settings_saved' => ['Politique médicale modifiée', 'medical', 'orange'],
        'training_course_created' => ['Formation créée', 'trainings', 'green'],
        'training_session_created' => ['Session créée', 'trainings', 'green'],
        'training_participants_added' => ['Participants ajoutés', 'trainings', 'blue'],
        'training_attendance_saved' => ['Présences de formation enregistrées', 'trainings', 'blue'],
        'training_session_finalized' => ['Session finalisée', 'trainings', 'green'],
        'payroll_period_created' => ['Période de paie créée', 'payroll', 'green'],
        'payroll_period_processed' => ['Paie calculée', 'payroll', 'orange'],
        'payroll_period_closed' => ['Période de paie clôturée', 'payroll', 'orange'],
        'payroll_journal_exported' => ['Journal de paie exporté', 'payroll', 'gray'],
        'payroll_simulation_calculated' => ['Simulation de paie', 'payroll', 'gray'],
        'payroll_simulation_pdf_exported' => ['Simulation de paie exportée', 'payroll', 'gray'],
        'payroll_item_created' => ['Rubrique de paie créée', 'payroll', 'green'],
        'payroll_item_updated' => ['Rubrique de paie modifiée', 'payroll', 'blue'],
        'payroll_item_deleted' => ['Rubrique de paie supprimée', 'payroll', 'red'],
        'tax_setting_created' => ['Tranche fiscale créée', 'payroll', 'green'],
        'tax_setting_updated' => ['Tranche fiscale modifiée', 'payroll', 'blue'],
        'tax_setting_deleted' => ['Tranche fiscale supprimée', 'payroll', 'red'],
        'social_contribution_created' => ['Cotisation créée', 'payroll', 'green'],
        'social_contribution_updated' => ['Cotisation modifiée', 'payroll', 'blue'],
        'social_contribution_deleted' => ['Cotisation supprimée', 'payroll', 'red'],
        'declaration_generated' => ['Déclaration générée', 'declarations', 'green'],
        'declaration_payment_updated' => ['Paiement de déclaration modifié', 'declarations', 'orange'],
        'declaration_proof_uploaded' => ['Preuve de paiement ajoutée', 'declarations', 'blue'],
        'company_created' => ['Entreprise créée', 'organization', 'green'],
        'company_updated' => ['Entreprise modifiée', 'organization', 'blue'],
        'company_deleted' => ['Entreprise supprimée', 'organization', 'red'],
        'company_status_changed' => ['Statut d’entreprise modifié', 'organization', 'orange'],
        'company_subscription_updated' => ['Abonnement modifié', 'organization', 'orange'],
        'company_branch_created' => ['Agence créée', 'organization', 'green'],
        'company_branch_deleted' => ['Agence supprimée', 'organization', 'red'],
        'department_created' => ['Département créé', 'organization', 'green'],
        'department_updated' => ['Département modifié', 'organization', 'blue'],
        'department_deleted' => ['Département supprimé', 'organization', 'red'],
        'position_created' => ['Poste créé', 'organization', 'green'],
        'position_updated' => ['Poste modifié', 'organization', 'blue'],
        'position_deleted' => ['Poste supprimé', 'organization', 'red'],
        'audit_logs_exported' => ['Journal d’activité exporté', 'reports', 'gray'],
    ];

    /** cle JSON => [libelle, table, expression SQL du nom] */
    private const REFERENCES = [
        'employee_id' => ['Employé', 'employees', "CONCAT(last_name, ' ', first_name, ' (', employee_number, ')')"],
        'target_user_id' => ['Compte', 'users', "CONCAT(first_name, ' ', last_name, ' (', email, ')')"],
        'contract_id' => ['Contrat', 'contracts', 'contract_number'],
        'new_contract_id' => ['Nouveau contrat', 'contracts', 'contract_number'],
        'department_id' => ['Département', 'departments', 'name'],
        'position_id' => ['Poste', 'positions', 'title'],
        'branch_id' => ['Agence', 'branches', 'name'],
        'company_id' => ['Entreprise', 'companies', 'name'],
        'role_id' => ['Rôle', 'roles', 'name'],
        'payroll_period_id' => ['Période', 'payroll_periods', 'name'],
        'declaration_id' => ['Déclaration', 'declarations', 'reference'],
        'document_id' => ['Document', 'employee_documents', 'title'],
        'leave_type_id' => ['Type de congé', 'leave_types', 'name'],
        'leave_request_id' => ['Demande', 'leave_requests', "(SELECT CONCAT(e.last_name, ' ', e.first_name, ', du ', DATE_FORMAT(leave_requests.start_date, '%d/%m/%Y'), ' au ', DATE_FORMAT(leave_requests.end_date, '%d/%m/%Y')) FROM employees e WHERE e.id = leave_requests.employee_id)"],
        'medical_request_id' => ['Demande', 'medical_requests', 'request_number'],
        'medical_provider_id' => ['Prestataire', 'medical_providers', 'name'],
        'medical_dependent_id' => ['Ayant droit', 'medical_dependents', "CONCAT(last_name, ' ', first_name)"],
        'training_course_id' => ['Formation', 'training_courses', 'title'],
        'training_session_id' => ['Session', 'training_sessions', 'title'],
        'subscription_plan_id' => ['Formule', 'subscription_plans', 'name'],
        'session_day_id' => ['Journée', 'training_session_days', "DATE_FORMAT(day_date, '%d/%m/%Y')"],
    ];

    /** table => [libelle, cle de REFERENCES donnant le nom de la ligne] */
    private const RECORDS = [
        'attendance' => ['Présence', null],
        'branches' => ['Agence', 'branch_id'],
        'companies' => ['Entreprise', 'company_id'],
        'contracts' => ['Contrat', 'contract_id'],
        'declarations' => ['Déclaration', 'declaration_id'],
        'departments' => ['Département', 'department_id'],
        'employees' => ['Employé', 'employee_id'],
        'employee_documents' => ['Document', 'document_id'],
        'leave_requests' => ['Demande de congé', 'leave_request_id'],
        'leave_types' => ['Type de congé', 'leave_type_id'],
        'medical_claims' => ['Facture médicale', null],
        'medical_coverage_settings' => ['Politique médicale', null],
        'medical_dependents' => ['Ayant droit', 'medical_dependent_id'],
        'medical_providers' => ['Prestataire', 'medical_provider_id'],
        'medical_requests' => ['Demande médicale', 'medical_request_id'],
        'payroll_items' => ['Rubrique de paie', null],
        'payroll_periods' => ['Période de paie', 'payroll_period_id'],
        'positions' => ['Poste', 'position_id'],
        'social_contribution_settings' => ['Cotisation', null],
        'subscriptions' => ['Abonnement', null],
        'tax_settings' => ['Tranche fiscale', null],
        'training_attendance' => ['Présence à la formation', null],
        'training_courses' => ['Formation', 'training_course_id'],
        'training_participants' => ['Participant', null],
        'training_sessions' => ['Session', 'training_session_id'],
        'users' => ['Compte', 'target_user_id'],
    ];

    /** Colonnes designant une autre ligne : colonne => [libelle, cle de REFERENCES] */
    private const LINKS = [
        'company_id' => ['Entreprise', 'company_id'],
        'employee_id' => ['Employé', 'employee_id'],
        'manager_id' => ['Responsable', 'employee_id'],
        'user_id' => ['Compte utilisateur', 'target_user_id'],
        'role_id' => ['Rôle', 'role_id'],
        'branch_id' => ['Agence', 'branch_id'],
        'department_id' => ['Département', 'department_id'],
        'position_id' => ['Poste', 'position_id'],
        'subscription_plan_id' => ['Formule d’abonnement', 'subscription_plan_id'],
        'renewed_from_id' => ['Contrat précédent', 'contract_id'],
        'payroll_period_id' => ['Période de paie', 'payroll_period_id'],
        'leave_type_id' => ['Type de congé', 'leave_type_id'],
        'medical_request_id' => ['Demande médicale', 'medical_request_id'],
        'dependent_id' => ['Ayant droit', 'medical_dependent_id'],
        'provider_id' => ['Prestataire', 'medical_provider_id'],
        'training_course_id' => ['Formation', 'training_course_id'],
        'training_session_id' => ['Session', 'training_session_id'],
        'training_session_day_id' => ['Journée de formation', 'session_day_id'],
        'approved_by' => ['Approuvé par', 'target_user_id'],
        'manager_approved_by' => ['Validé par (manager)', 'target_user_id'],
        'hr_approved_by' => ['Validé par (RH)', 'target_user_id'],
        'requested_by' => ['Demandé par', 'target_user_id'],
        'verified_by' => ['Vérifié par', 'target_user_id'],
    ];

    private const COLUMNS = [
        'accepted_amount' => 'Montant accepté', 'address' => 'Adresse', 'agreement_reference' => 'Référence de convention',
        'annual_days' => 'Jours par an', 'annual_dependent_ceiling' => 'Plafond annuel par ayant droit',
        'annual_employee_ceiling' => 'Plafond annuel par employé', 'approved_amount' => 'Montant approuvé',
        'approved_at' => 'Approuvé le', 'attendance_date' => 'Journée', 'attendance_rate' => 'Taux de présence (%)',
        'base_salary' => 'Salaire de base', 'billed_amount' => 'Montant facturé', 'birth_date' => 'Date de naissance',
        'birth_place' => 'Lieu de naissance', 'budget' => 'Budget', 'calculation_type' => 'Mode de calcul',
        'care_type' => 'Type de soins', 'category' => 'Catégorie', 'ceiling_amount' => 'Plafond',
        'certificate_issued' => 'Certificat délivré', 'certificate_valid_months' => 'Validité du certificat (mois)',
        'check_in' => 'Heure d’entrée', 'check_out' => 'Heure de sortie', 'children_covered' => 'Enfants couverts',
        'city' => 'Ville', 'cnss_employee_total' => 'CNSS employés', 'cnss_employer_total' => 'CNSS employeur',
        'code' => 'Code', 'contact_name' => 'Personne de contact', 'contract_number' => 'Numéro du contrat',
        'contract_type' => 'Type de contrat', 'contribution_code' => 'Code de cotisation', 'country' => 'Pays',
        'coverage_end' => 'Fin de couverture', 'coverage_rate' => 'Taux de couverture (%)',
        'coverage_start' => 'Début de couverture', 'covered_amount' => 'Montant pris en charge', 'currency' => 'Devise',
        'default_amount' => 'Montant par défaut', 'default_coverage_rate' => 'Taux de couverture par défaut (%)',
        'default_duration_days' => 'Durée (jours)', 'default_rate' => 'Taux par défaut (%)',
        'description' => 'Description', 'document_reference' => 'Référence du document', 'document_type' => 'Type de document',
        'due_date' => 'Échéance', 'email' => 'Email', 'emergency_contact_name' => 'Contact d’urgence',
        'emergency_contact_phone' => 'Téléphone d’urgence', 'employee_number' => 'Matricule',
        'employee_rate' => 'Taux employé (%)', 'employee_share' => 'Part de l’employé',
        'employer_charges_total' => 'Charges employeur', 'employer_rate' => 'Taux employeur (%)',
        'employment_status' => 'Statut de l’employé', 'end_date' => 'Date de fin', 'end_time' => 'Heure de fin',
        'ends_at' => 'Fin', 'expires_at' => 'Expire le', 'file_name' => 'Nom du fichier', 'file_path' => 'Fichier',
        'final_status' => 'Résultat', 'first_name' => 'Prénom', 'gender' => 'Sexe', 'hire_date' => 'Date d’embauche',
        'hr_approved_at' => 'Validation RH le', 'hr_status' => 'Validation RH', 'industry' => 'Secteur d’activité',
        'inpp_employee_total' => 'INPP employés', 'inpp_employer_total' => 'INPP employeur',
        'invitation_status' => 'Invitation', 'invoice_date' => 'Date de facture', 'invoice_number' => 'Numéro de facture',
        'ipr_total' => 'IPR', 'is_active' => 'Actif', 'is_head_office' => 'Siège principal', 'last_name' => 'Nom',
        'legal_name' => 'Raison sociale', 'location' => 'Lieu', 'manager_approved_at' => 'Validation manager le',
        'manager_status' => 'Validation manager', 'marital_status' => 'État civil', 'max_child_age' => 'Âge maximal des enfants',
        'medical_reason' => 'Motif médical', 'middle_name' => 'Postnom', 'mime_type' => 'Format du fichier',
        'min_attendance_rate' => 'Présence minimale (%)', 'name' => 'Nom', 'national_id' => 'Identification nationale',
        'notes' => 'Remarques', 'objectives' => 'Objectifs', 'onem_employee_total' => 'ONEM employés',
        'onem_employer_total' => 'ONEM employeur', 'paid' => 'Congé payé', 'paid_at' => 'Payé le',
        'parents_covered' => 'Parents couverts', 'password' => 'Mot de passe', 'payment_status' => 'Paiement',
        'payroll_recovery_enabled' => 'Récupération sur la paie', 'pdf_path' => 'PDF du contrat',
        'period_month' => 'Mois', 'period_year' => 'Année', 'phone' => 'Téléphone', 'photo_path' => 'Photo',
        'probation_ends_at' => 'Fin de période d’essai', 'proof_mime' => 'Format de la preuve',
        'proof_name' => 'Nom de la preuve', 'proof_path' => 'Preuve de paiement', 'provider' => 'Organisme',
        'provider_type' => 'Type de prestataire', 'province' => 'Province', 'rate' => 'Taux (%)', 'reason' => 'Motif',
        'reference' => 'Référence', 'registration_number' => 'RCCM', 'rejected_amount' => 'Montant rejeté',
        'rejection_reason' => 'Motif du refus', 'relationship' => 'Lien de parenté', 'renewed_at' => 'Renouvelé le',
        'request_number' => 'Numéro de demande', 'requested_amount' => 'Montant demandé',
        'salary_withheld_total' => 'Retenues sur salaires', 'score' => 'Note', 'signed_contract_mime' => 'Format du contrat signé',
        'signed_contract_name' => 'Nom du contrat signé', 'signed_contract_path' => 'Contrat signé',
        'spouse_covered' => 'Conjoint couvert', 'start_date' => 'Date de début', 'start_time' => 'Heure de début',
        'starts_at' => 'Début', 'status' => 'Statut', 'student_child_age' => 'Âge maximal des enfants étudiants',
        'student_until' => 'Étudiant jusqu’au', 'tax_code' => 'Code fiscal', 'tax_number' => 'NIF',
        'taxable' => 'Imposable', 'termination_date' => 'Date de départ', 'threshold_max' => 'Seuil maximum',
        'threshold_min' => 'Seuil minimum', 'title' => 'Intitulé', 'total_days' => 'Nombre de jours',
        'total_due' => 'Total à payer', 'trainer_name' => 'Formateur', 'trial_ends_at' => 'Fin de l’essai', 'type' => 'Type',
        'verified_at' => 'Vérifié le', 'voucher_expires_at' => 'Bon valable jusqu’au',
        'voucher_issued_at' => 'Bon émis le', 'voucher_valid_days' => 'Validité du bon (jours)',
    ];

    private const BOOLEANS = [
        'is_head_office', 'paid', 'spouse_covered', 'children_covered', 'parents_covered',
        'payroll_recovery_enabled', 'taxable', 'is_active', 'certificate_issued',
    ];

    private const CODES = [
        'cdi' => 'CDI', 'cdd' => 'CDD', 'fixed' => 'Montant fixe', 'percentage' => 'Pourcentage',
        'male' => 'Homme', 'female' => 'Femme', 'other' => 'Autre', 'single' => 'Célibataire', 'married' => 'Marié(e)',
        'divorced' => 'Divorcé(e)', 'widowed' => 'Veuf / veuve', 'on_leave' => 'En congé', 'terminated' => 'Terminé',
        'draft' => 'Brouillon', 'expired' => 'Expiré', 'consultant' => 'Consultant', 'internship' => 'Stage',
        'temporary' => 'Temporaire', 'approved' => 'Approuvé', 'rejected' => 'Refusé', 'cancelled' => 'Annulé',
        'received' => 'Reçu', 'validated' => 'Validé', 'submitted' => 'Soumis', 'voucher_issued' => 'Bon émis',
        'invoiced' => 'Facturé', 'spouse' => 'Conjoint(e)', 'child' => 'Enfant', 'father' => 'Père', 'mother' => 'Mère',
        'hospital' => 'Hôpital', 'clinic' => 'Clinique', 'pharmacy' => 'Pharmacie', 'laboratory' => 'Laboratoire',
        'consultation' => 'Consultation', 'hospitalization' => 'Hospitalisation', 'maternity' => 'Maternité',
        'dental' => 'Dentaire', 'optical' => 'Optique', 'emergency' => 'Urgence', 'earning' => 'Gain',
        'deduction' => 'Retenue', 'tax' => 'Impôt', 'contribution' => 'Cotisation', 'open' => 'Ouvert',
        'processing' => 'En traitement', 'closed' => 'Clôturé', 'trial' => 'Essai', 'past_due' => 'Impayé',
        'excused' => 'Excusé', 'invited' => 'Invité', 'confirmed' => 'Confirmé', 'declined' => 'Décliné',
        'completed' => 'Terminé', 'failed' => 'Échoué', 'planned' => 'Planifié', 'ongoing' => 'En cours',
        'present' => 'Présent', 'absent' => 'Absent', 'half_day' => 'Demi-journée', 'holiday' => 'Jour férié',
        'leave' => 'Congé',
    ];

    private const FIELDS = [
        'email' => 'Email',
        'status' => 'Statut',
        'payment_status' => 'Paiement',
        'attendance_date' => 'Journée',
        'saved' => 'Lignes enregistrées',
        'reason' => 'Motif',
        'processed' => 'Bulletins',
        'target_net' => 'Net cible',
        'base_salary' => 'Salaire de base',
        'month' => 'Mois',
        'employees' => 'Employés',
        'name' => 'Nom',
        'count' => 'Nombre',
        'rows' => 'Lignes',
        'id' => 'Référence',
        'effects' => 'Permissions',
        'permission_ids' => 'Permissions délégables',
        'subscription_id' => 'Abonnement',
        'medical_claim_id' => 'Facture',
        'medical_coverage_setting_id' => 'Politique',
        'training_session_day_id' => 'Journée de formation',
    ];

    private const VALUES = [
        'active' => 'Actif', 'inactive' => 'Inactif', 'blocked' => 'Bloqué', 'suspended' => 'Suspendu',
        'pending' => 'En attente', 'paid' => 'Payé', 'late' => 'En retard',
    ];

    /** Explications affichees dans le detail, pour les actions qui ne parlent pas d'elles-memes. */
    private const EXPLANATIONS = [
        'login_failed' => 'La connexion a été refusée : email ou mot de passe incorrect, ou compte inactif.',
        'user_password_reset' => 'Un nouveau mot de passe a été défini pour ce compte. L’ancien ne fonctionne plus.',
        'user_permissions_updated' => 'Ces réglages s’ajoutent aux droits du rôle de l’utilisateur, ou les retirent.',
        'permission_delegation_updated' => 'Cet administrateur RH peut accorder ou retirer les permissions ci-dessous aux utilisateurs de son entreprise.',
        'employee_archived' => 'L’employé n’apparaît plus dans les listes, mais son dossier est conservé.',
        'attendance_day_closed' => 'Les présences de cette journée ne peuvent plus être modifiées, sauf réouverture par le super administrateur.',
        'attendance_day_locked' => 'Les présences de cette journée ne peuvent plus être modifiées, sauf réouverture par le super administrateur.',
        'attendance_day_open' => 'Les présences de cette journée peuvent de nouveau être modifiées.',
        'leave_manager_approved' => 'La demande attendait ensuite la validation des RH.',
        'leave_hr_approved' => 'La demande est définitivement approuvée.',
        'payroll_period_processed' => 'Les bulletins de la période ont été calculés ou recalculés.',
        'payroll_simulation_calculated' => 'Simple simulation : aucun bulletin n’a été créé ni modifié.',
        'payroll_simulation_pdf_exported' => 'Simple simulation : aucun bulletin n’a été créé ni modifié.',
        'medical_claim_validated' => 'La facture a été acceptée, mais pas encore payée.',
        'contracts_expired' => 'Les contrats dont la date de fin est dépassée sont passés au statut « expiré ».',
    ];

    private const ATTENDANCE_STATUSES = [
        'present' => 'Présent', 'late' => 'En retard', 'absent' => 'Absent',
        'half_day' => 'Demi-journée', 'leave' => 'Congé', 'holiday' => 'Jour férié',
    ];

    public function page(?int $companyId, array $filters, int $page, int $perPage = 50): array
    {
        [$where, $params] = $this->conditions($companyId, $filters);
        $total = (int) Database::query(
            "SELECT COUNT(*) FROM audit_logs LEFT JOIN users ON users.id = audit_logs.user_id WHERE {$where}",
            $params
        )->fetchColumn();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $lastPage));

        return [
            'rows' => $this->rows($where, $params, $perPage, ($page - 1) * $perPage),
            'total' => $total,
            'page' => $page,
            'last_page' => $lastPage,
        ];
    }

    /** Detail d'une action, redige pour un utilisateur non technique. */
    public function detail(int $id, ?int $companyId): ?array
    {
        [$where, $params] = $this->conditions($companyId, []);
        $params['id'] = $id;
        $row = $this->rows($where . ' AND audit_logs.id = :id', $params, 1, 0)[0] ?? null;
        if ($row === null) {
            return null;
        }

        $data = json_decode((string) ($row['new_values'] ?? ''), true);
        $data = is_array($data) ? $data : [];
        $time = strtotime($row['created_at']);
        $actor = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $isBulk = $row['action'] === 'attendance_bulk_saved';
        // L'auteur d'un echec de connexion est inconnu : seul le compte vise est certain.
        $isFailedLogin = $row['action'] === 'login_failed' && $actor !== '';

        // Les permissions et les presences ont leur propre section.
        $hidden = ['Permissions', 'Permissions délégables', 'Données'];
        if ($isBulk) {
            $hidden[] = 'Lignes enregistrées';
        }
        $details = array_values(array_filter(
            $row['details'],
            static fn(array $detail): bool => !in_array($detail['label'], $hidden, true)
        ));

        return [
            'title' => $row['action_label'],
            'tone' => $row['tone'],
            'summary' => sprintf(
                $isFailedLogin ? '%s sur le compte de %s, le %s à %s.' : '%s par %s, le %s à %s.',
                $row['action_label'],
                $actor !== '' ? $actor : 'une personne non identifiée',
                date('d/m/Y', $time),
                date('H:i', $time)
            ),
            'explanation' => self::EXPLANATIONS[$row['action']] ?? '',
            'details' => $details,
            'changes' => $isBulk ? $this->attendanceChanges($row, (string) ($data['attendance_date'] ?? '')) : null,
            'records' => $this->recordChanges($data['_changes'] ?? []),
            'records_note' => $this->recordsNote($row['action'], $data),
            'permissions' => $this->permissionList($data),
            'context' => array_values(array_filter([
                ['label' => $isFailedLogin ? 'Compte visé' : 'Utilisateur', 'value' => $actor !== '' ? $actor : 'Non identifié'],
                ['label' => 'Rôle actuel', 'value' => $row['role_name'] ?? ''],
                ['label' => 'Entreprise', 'value' => $row['company_name'] ?? ''],
                ['label' => 'Rubrique', 'value' => $row['module_label']],
                ['label' => 'Date et heure', 'value' => date('d/m/Y à H:i:s', $time)],
                ['label' => 'Appareil', 'value' => $this->device((string) ($row['user_agent'] ?? ''))],
                ['label' => 'Adresse IP', 'value' => $row['ip_address'] ?? ''],
            ], static fn(array $item): bool => $item['value'] !== '')),
        ];
    }

    /** Donnees encodees, modifiees ou supprimees par l'action, avec des libelles lisibles. */
    private function recordChanges(array $changes): array
    {
        $ids = [];
        foreach ($changes as $change) {
            $key = self::RECORDS[$change['table']][1] ?? null;
            if ($key !== null) {
                $ids[$key][(int) $change['id']] = true;
            } elseif (!empty($change['employee_id'])) {
                $ids['employee_id'][(int) $change['employee_id']] = true;
            }
            foreach ($change['fields'] as $column => $values) {
                if (isset(self::LINKS[$column])) {
                    foreach (array_filter($values) as $id) {
                        $ids[self::LINKS[$column][1]][(int) $id] = true;
                    }
                }
            }
        }
        $names = $this->referenceNames($ids);

        $records = [];
        foreach ($changes as $change) {
            [$label, $key] = self::RECORDS[$change['table']] ?? [$change['table'], null];
            $name = $key !== null
                ? ($names[$key][(int) $change['id']] ?? '')
                : ($names['employee_id'][(int) ($change['employee_id'] ?? 0)] ?? $change['name'] ?? '');
            $fields = [];
            foreach ($change['fields'] as $column => [$old, $new]) {
                // Identifiant interne : l'employe concerne figure deja dans la fiche.
                if ($column === 'training_participant_id') {
                    continue;
                }
                $fields[] = [
                    'label' => $this->columnLabel($column),
                    'before' => $this->columnValue($column, $old, $names),
                    'after' => $old === '*' && $new === '*' ? 'Remplacé' : $this->columnValue($column, $new, $names),
                ];
            }
            $records[] = [
                'title' => $label . ($name !== '' ? ' : ' . $name : ''),
                'operation' => $change['operation'],
                'fields' => $fields,
            ];
        }

        return $records;
    }

    /** Explique l'absence de donnees, pour les actions qui en comportent normalement. */
    private function recordsNote(string $action, array $data): string
    {
        if (!empty($data['_changes'])
            || in_array($action, ['attendance_bulk_saved', 'user_permissions_updated', 'permission_delegation_updated'], true)
            || !preg_match('/_(created|updated|changed|archived|deleted|requested|check_in|check_out|marked|saved)$/', $action)) {
            return '';
        }

        return isset($data['_changes'])
            ? 'Enregistré sans aucune modification des données.'
            : 'Le contenu n’a pas été conservé pour cette action, par exemple parce qu’elle est antérieure à cette fonction.';
    }

    private function columnLabel(string $column): string
    {
        return self::LINKS[$column][0] ?? self::COLUMNS[$column] ?? ucfirst(str_replace('_', ' ', $column));
    }

    private function columnValue(string $column, ?string $value, array $names): string
    {
        if ($value === null) {
            return '';
        }
        if ($value === '*') {
            return $column === 'password' ? 'Défini (valeur masquée)' : 'Fichier joint';
        }
        if (isset(self::LINKS[$column])) {
            return (string) ($names[self::LINKS[$column][1]][(int) $value] ?? '#' . (int) $value);
        }
        if (in_array($column, self::BOOLEANS, true)) {
            return $value === '1' ? 'Oui' : 'Non';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $value, $date)) {
            return date(isset($date[1]) ? 'd/m/Y à H:i' : 'd/m/Y', strtotime($value));
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $value)) {
            return substr($value, 0, 5);
        }
        if (preg_match('/(amount|rate|ceiling|total|salary|budget|share|days|due|score|threshold_m..)$/', $column)
            && preg_match('/^-?\d+\.(\d+)$/', $value, $number)) {
            $decimals = strlen(rtrim($number[1], '0'));
            return number_format((float) $value, $decimals === 0 ? 0 : max(2, $decimals), ',', ' ');
        }
        if (preg_match('/(status|type|gender|relationship)$/', $column)) {
            return self::CODES[$value] ?? self::VALUES[$value] ?? $value;
        }

        return $value;
    }

    /** Resume des donnees touchees, pour la liste et l'export. */
    private function changesSummary(array $changes): string
    {
        $created = 0;
        $deleted = 0;
        $columns = [];
        foreach ($changes as $change) {
            if ($change['operation'] === 'create') {
                $created++;
            } elseif ($change['operation'] === 'delete') {
                $deleted++;
            } else {
                foreach (array_keys($change['fields']) as $column) {
                    $columns[$this->columnLabel($column)] = true;
                }
            }
        }

        $parts = [];
        if ($columns !== []) {
            $more = count($columns) - 4;
            $parts[] = implode(', ', array_slice(array_keys($columns), 0, 4)) . ($more > 0 ? " et {$more} autre(s)" : '');
        }
        if ($created > 0) {
            $parts[] = $created . ' fiche(s) encodée(s)';
        }
        if ($deleted > 0) {
            $parts[] = $deleted . ' fiche(s) retirée(s)';
        }

        return implode(' ; ', $parts);
    }

    private function referenceNames(array $ids): array
    {
        $names = [];
        foreach ($ids as $key => $set) {
            [, $table, $expression] = self::REFERENCES[$key];
            $records = Database::query(
                "SELECT id, {$expression} AS label FROM {$table} WHERE id IN (" . implode(',', array_keys($set)) . ')'
            )->fetchAll();
            $names[$key] = array_column($records, 'label', 'id');
        }

        return $names;
    }

    /** Presences reellement modifiees par un enregistrement : celles ecrites depuis le precedent. */
    private function attendanceChanges(array $log, string $date): array
    {
        if ($log['company_id'] === null || $log['user_id'] === null || $date === '') {
            return [];
        }

        $previous = Database::query(
            "SELECT MAX(created_at) FROM audit_logs
             WHERE action = 'attendance_bulk_saved' AND company_id = :company_id
             AND user_id = :user_id AND id < :id",
            ['company_id' => $log['company_id'], 'user_id' => $log['user_id'], 'id' => $log['id']]
        )->fetchColumn();
        $from = date('Y-m-d H:i:s', strtotime($log['created_at']) - 120);
        if ($previous && $previous > $from) {
            $from = $previous;
        }

        $rows = Database::query(
            "SELECT attendance_changes.old_values, attendance_changes.new_values,
                    employees.first_name, employees.last_name, employees.employee_number
             FROM attendance_changes
             LEFT JOIN employees ON employees.id = attendance_changes.employee_id
             WHERE attendance_changes.company_id = :company_id
             AND attendance_changes.attendance_date = :attendance_date
             AND attendance_changes.changed_by = :user_id
             AND attendance_changes.employee_id IS NOT NULL
             AND attendance_changes.created_at > :from_time
             AND attendance_changes.created_at <= :to_time
             ORDER BY employees.last_name ASC, employees.first_name ASC, attendance_changes.id ASC",
            [
                'company_id' => $log['company_id'], 'attendance_date' => $date,
                'user_id' => $log['user_id'], 'from_time' => $from, 'to_time' => $log['created_at'],
            ]
        )->fetchAll();

        $changes = [];
        foreach ($rows as $row) {
            $before = $this->attendanceText($row['old_values']);
            $after = $this->attendanceText($row['new_values']);
            if ($before !== $after) {
                $changes[] = [
                    'name' => trim(($row['last_name'] ?? '') . ' ' . ($row['first_name'] ?? '')) ?: 'Employé supprimé',
                    'number' => $row['employee_number'] ?? '',
                    'before' => $before,
                    'after' => $after,
                ];
            }
        }

        return $changes;
    }

    private function attendanceText(?string $json): string
    {
        $values = json_decode((string) $json, true);
        if (!is_array($values)) {
            return 'Non encodé';
        }
        $parts = [self::ATTENDANCE_STATUSES[$values['status'] ?? ''] ?? 'Non encodé'];
        if (!empty($values['check_in'])) {
            $parts[] = 'entrée ' . substr($values['check_in'], 0, 5);
        }
        if (!empty($values['check_out'])) {
            $parts[] = 'sortie ' . substr($values['check_out'], 0, 5);
        }
        $note = trim((string) ($values['notes'] ?? ''));

        return implode(', ', $parts) . ($note !== '' ? ' (' . $note . ')' : '');
    }

    private function permissionList(array $data): array
    {
        $effects = [];
        if (is_array($data['effects'] ?? null)) {
            $labels = ['allow' => 'Autorisée', 'deny' => 'Refusée'];
            foreach ($data['effects'] as $id => $effect) {
                $effects[(int) $id] = $labels[is_string($effect) ? $effect : ''] ?? 'Selon le rôle';
            }
        } elseif (is_array($data['permission_ids'] ?? null)) {
            foreach ($data['permission_ids'] as $id) {
                $effects[(int) $id] = 'Délégable';
            }
        }
        if ($effects === []) {
            return [];
        }

        $records = Database::query(
            'SELECT id, name FROM permissions WHERE id IN (' . implode(',', array_keys($effects)) . ') ORDER BY name ASC'
        )->fetchAll();

        return array_map(
            static fn(array $record): array => ['label' => $record['name'], 'value' => $effects[(int) $record['id']]],
            $records
        );
    }

    private function device(string $userAgent): string
    {
        $match = static function (array $patterns) use ($userAgent): string {
            foreach ($patterns as $pattern => $label) {
                if (strpos($userAgent, $pattern) !== false) {
                    return $label;
                }
            }
            return '';
        };
        // L'ordre compte : Edge et Opera se presentent aussi comme Chrome, et Chrome comme Safari.
        $browser = $match(['Edg' => 'Microsoft Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'CriOS/' => 'Chrome', 'Safari/' => 'Safari']);
        $system = $match(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Macintosh' => 'Mac', 'Linux' => 'Linux']);

        return $browser !== '' && $system !== '' ? "{$browser} sur {$system}" : $browser . $system;
    }

    public function exportRows(?int $companyId, array $filters, int $limit): array
    {
        [$where, $params] = $this->conditions($companyId, $filters);

        return $this->rows($where, $params, $limit, 0);
    }

    public function stats(?int $companyId, array $filters): array
    {
        [$where, $params] = $this->conditions($companyId, $filters);

        return Database::query(
            "SELECT COUNT(*) AS total,
                    COUNT(DISTINCT audit_logs.user_id) AS users,
                    COALESCE(SUM(audit_logs.action = 'login_failed'), 0) AS failed,
                    COALESCE(SUM(audit_logs.action LIKE '%\\_deleted' OR audit_logs.action = 'employee_archived'), 0) AS deleted
             FROM audit_logs
             LEFT JOIN users ON users.id = audit_logs.user_id
             WHERE {$where}",
            $params
        )->fetch();
    }

    public function options(?int $companyId): array
    {
        return [
            'users' => Database::query(
                'SELECT id, first_name, last_name, deleted_at FROM users'
                . ($companyId === null ? '' : ' WHERE company_id = :company_id')
                . ' ORDER BY last_name ASC, first_name ASC',
                $companyId === null ? [] : ['company_id' => $companyId]
            )->fetchAll(),
            'companies' => $companyId === null
                ? Database::query('SELECT id, name FROM companies WHERE deleted_at IS NULL ORDER BY name ASC')->fetchAll()
                : [],
        ];
    }

    private function rows(string $where, array $params, int $limit, int $offset): array
    {
        $rows = Database::query(
            "SELECT audit_logs.*, users.first_name, users.last_name, users.email AS user_email,
                    roles.name AS role_name, companies.name AS company_name
             FROM audit_logs
             LEFT JOIN users ON users.id = audit_logs.user_id
             LEFT JOIN roles ON roles.id = users.role_id
             LEFT JOIN companies ON companies.id = audit_logs.company_id
             WHERE {$where}
             ORDER BY audit_logs.created_at DESC, audit_logs.id DESC
             LIMIT " . max(1, $limit) . ' OFFSET ' . max(0, $offset),
            $params
        )->fetchAll();

        return $this->describe($rows);
    }

    private function conditions(?int $companyId, array $filters): array
    {
        $where = ['audit_logs.deleted_at IS NULL'];
        $params = [];

        if ($companyId !== null) {
            // Les anciennes entrees sans entreprise sont rattachees par leur auteur.
            $where[] = '(audit_logs.company_id = :company_id OR (audit_logs.company_id IS NULL AND users.company_id = :actor_company_id))';
            $params['company_id'] = $companyId;
            $params['actor_company_id'] = $companyId;
        } elseif (!empty($filters['company_id'])) {
            $where[] = 'audit_logs.company_id = :filter_company_id';
            $params['filter_company_id'] = (int) $filters['company_id'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'audit_logs.user_id = :user_id';
            $params['user_id'] = (int) $filters['user_id'];
        }

        $action = (string) ($filters['action'] ?? '');
        if (strncmp($action, 'module:', 7) === 0) {
            $module = substr($action, 7);
            $keys = [];
            foreach (self::ACTIONS as $name => $meta) {
                if ($meta[1] === $module) {
                    $key = 'action_' . count($keys);
                    $keys[] = ':' . $key;
                    $params[$key] = $name;
                }
            }
            $where[] = $keys === [] ? '1 = 0' : 'audit_logs.action IN (' . implode(', ', $keys) . ')';
        } elseif ($action !== '') {
            $where[] = 'audit_logs.action = :action';
            $params['action'] = $action;
        }

        if (!empty($filters['from'])) {
            $where[] = 'audit_logs.created_at >= :from_date';
            $params['from_date'] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $where[] = 'audit_logs.created_at < DATE_ADD(:to_date, INTERVAL 1 DAY)';
            $params['to_date'] = $filters['to'];
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $where[] = "(CONCAT(users.first_name, ' ', users.last_name) LIKE :q_name
                OR CONCAT(users.last_name, ' ', users.first_name) LIKE :q_name_reversed
                OR users.email LIKE :q_email OR audit_logs.ip_address LIKE :q_ip
                OR audit_logs.new_values LIKE :q_values)";
            foreach (['q_name', 'q_name_reversed', 'q_email', 'q_ip', 'q_values'] as $key) {
                $params[$key] = $like;
            }
        }

        return [implode(' AND ', $where), $params];
    }

    /** Ajoute a chaque ligne un libelle et des details lisibles, sans requete par ligne. */
    private function describe(array $rows): array
    {
        $ids = [];
        foreach ($rows as &$row) {
            $data = json_decode((string) ($row['new_values'] ?? ''), true);
            $row['data'] = is_array($data) ? $data : [];
            foreach ($row['data'] as $key => $value) {
                if (isset(self::REFERENCES[$key]) && is_numeric($value)) {
                    $ids[$key][(int) $value] = true;
                }
            }
        }
        unset($row);

        $names = $this->referenceNames($ids);

        foreach ($rows as &$row) {
            $meta = self::ACTIONS[$row['action']] ?? [$row['action'], '', 'gray'];
            $row['action_label'] = $meta[0];
            $row['module_label'] = self::MODULES[$meta[1]] ?? 'Autre';
            $row['tone'] = $meta[2];
            $row['details'] = [];
            foreach ($row['data'] as $key => $value) {
                if ($value === null || $value === '' || $value === []) {
                    continue;
                }
                if ($key === '_changes') {
                    $label = 'Données';
                    $value = $this->changesSummary($value);
                } elseif (isset(self::REFERENCES[$key])) {
                    $label = self::REFERENCES[$key][0];
                    $value = $names[$key][(int) $value] ?? '#' . (int) $value;
                } else {
                    $label = self::FIELDS[$key] ?? ucfirst(str_replace('_', ' ', (string) $key));
                    $value = $this->formatValue((string) $key, $value);
                }
                $row['details'][] = ['label' => $label, 'value' => $value];
            }
            unset($row['data']);
        }
        unset($row);

        return $rows;
    }

    private function formatValue(string $key, $value): string
    {
        if ($key === 'effects' && is_array($value)) {
            $effects = array_count_values(array_filter($value, 'is_string'));
            return ($effects['allow'] ?? 0) . ' autorisée(s), ' . ($effects['deny'] ?? 0) . ' refusée(s)';
        }
        if (is_array($value)) {
            return (string) count($value);
        }
        if (is_float($value)) {
            return number_format($value, 2, ',', ' ');
        }
        $value = is_bool($value) ? ($value ? 'Oui' : 'Non') : (string) $value;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $date)) {
            return "{$date[3]}/{$date[2]}/{$date[1]}";
        }

        return self::VALUES[$value] ?? $value;
    }
}
