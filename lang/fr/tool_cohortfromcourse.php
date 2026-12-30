<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Language strings of the tool_cohortfromcourse plugin.
 *
 * @package   tool_cohortfromcourse
 * @copyright 2015 Valery Fremaux
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

// Privacy.
$string['backtocourse'] = 'Revenir au cours';
$string['cohortexported'] = 'Les cohorte(s) ont été exportées';
$string['cohortfromcourse:exportalltosystemcontext'] = 'Exporter les inscrits dans une cohorte système à partir de tous les cours';
$string['cohortfromcourse:exportanytosystemcontext'] = 'Peut exporter vers le contexte de site';
$string['cohortfromcourse:exporttomycontexts'] = 'Exporter les inscrits dans un contexte accessible';
$string['cohortfromcourse:exporttosystemcontext'] = 'Exporter les inscrits dans une cohorte système';
$string['configallowsystemcontextforall'] = 'Permettre à tous d\'exporter dans les cohortes système';
$string['configallowsystemcontextforall_desc'] = 'Si activé, alors tous les utilisateurs ayant la possibilité d\'exporter
au niveau du cours pourront aussi exporter ';
$string['confirm'] = 'Confirmer';
$string['coursecohort'] = 'Générer la cohorte de cours';
$string['coursecohort_help'] = 'Génère une seule cohorte avec tous les participants du cours dans les rôles sélectionnés';
$string['erroremptyname'] = 'Le nom de cohorte doit être renseigné';
$string['erroridnumbercollision'] = 'Cet identifiant de cohorte est déjà utilisé par un autre enregistrement';
$string['exportcontext'] = 'Contexte des cohortes générées';
$string['exporttocohort'] = 'Faire des cohortes à partir des inscrits';
$string['groupscohorts'] = 'Générer les cohortes de groupes';
$string['groupscohorts_help'] = 'Génère une cohorte par groupe avec ses participants dans les rôles sélectionnés';
$string['idnumber'] = 'Identifiant de cohorte';
$string['name'] = 'Nom (ou préfixe) de la cohorte';
$string['oneofisneeded'] = 'Au moins une des deux options doit être cochée.';
$string['pluginname'] = 'Importer une cohorte à partir du cours';
$string['privacy:metadata'] = 'L\'outil d\'Import d\'une Cohorte à Partir du Cours ne détient directement aucune donnée relative aux utilisateurs.';


$string['rolestoexport'] = 'Rôles à exporter dans la cohorte';
$string['someexist'] = 'Certaines cohortes existent déjà. Confirmer';
$string['system'] = 'Cohorte système';
$string['viewcohorts'] = 'Aller à l\'administration des cohortes';



