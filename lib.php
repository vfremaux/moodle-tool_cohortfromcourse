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
 * Library functions of the tool_cohortfromcourse plugin.
 *
 * @package tool_cohortfromcourse
 * @copyright 2015 Valery Fremaux
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

require_once($CFG->dirroot.'/cohort/lib.php');

/**
 * Cohort importer from course enrolled users
 *
 * @package    tool_cohortfromcourse
 * @version    moodle 2.x
 * @author     Valery Fremaux (valery.fremaux@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Plugs into course navigation menu access to the tool.
 * @package tool_cohortfromcourse
 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
 */
function tool_cohortfromcourse_extend_navigation_course($navigation, $course, $context) {
    global $COURSE;

    $context = context_course::instance($COURSE->id);
    $caps = ['tool/cohortfromcourse:exporttomycontexts', 'tool/cohortfromcourse:exporttosystemcontext'];
    if (has_any_capability($caps, $context) && $COURSE->id > SITEID) {
        $url = new moodle_url('/admin/tool/cohortfromcourse/index.php', ['id' => $COURSE->id]);
        $str = get_string('exporttocohort', 'tool_cohortfromcourse');
        $icon = new pix_icon('i/enrolusers', '');
        $node = $navigation->find('users', navigation_node::TYPE_CONTAINER);
        $node->add($str, $url, navigation_node::TYPE_SETTING, null, 'exporttocohort', $icon);
    }
}

/**
 * Tool cohortfromcourse save.
 * @param mixed $oldrec
 * @param object $data
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 */
function tool_cohortfromcourse_save($oldrec, $data) {
    global $DB, $COURSE;

    $roles = $data->roles;

    if (is_null($oldrec)) {
        unset($data->id);
        unset($data->roles);
        $cohortid = cohort_add_cohort($data);
    } else {
        $oldrec->timemodified = time();
        $oldrec->description = $data->description;
        $oldrec->idnumber = $data->idnumber;
        cohort_update_cohort($data);
        $cohortid = $oldrec->id;
    }

    // Now update members.
    list($insql, $inparams) = $DB->get_in_or_equal($roles);
    $sql = '
        SELECT DISTINCT
            ue.userid
        FROM
            {user_enrolments} ue,
            {enrol} e,
            {context} ctx,
            {role_assignments} ra
        WHERE
            ue.userid = ra.userid AND
            ue.enrolid = e.id AND
            ctx.instanceid = e.courseid AND
            ctx.contextlevel = 50 AND
            ra.contextid = ctx.id AND
            e.status = 0 AND
            ue.status = 0 AND
            e.courseid = ? AND
            ra.roleid '.$insql;
    $params[] = $COURSE->id;
    if (!empty($inparams)) {
        foreach ($inparams as $p) {
            $params[] = $p;
        }
    }
    $members = $DB->get_records_sql($sql, $params);

    // Scan and register old members.
    $oldmemberkeys = [];
    $oldmemberreg = [];
    if ($oldmembers = $DB->get_records('cohort_members', ['cohortid' => $cohortid])) {
        foreach ($oldmembers as $om) {
            $oldmemberkeys[] = $om->userid;
            $oldmemberreg[$om->userid] = true;
        }
    }

    if ($members) {
        // Add missing members and unregister them from old members.
        foreach (array_keys($members) as $mid) {
            if (!in_array($mid, $oldmemberkeys)) {
                cohort_add_member($cohortid, $mid);
                unset($oldmemberreg[$mid]);
            }
        }
    }

    // Remove outgoing users.
    if (!empty($oldmemberreg)) {
        foreach (array_keys($oldmemberreg) as $omid) {
            cohort_remove_member($cohortid, $omid);
        }
    }
}

/**
 * Tool cohortfromcourse group save.
 * @param mixed $oldrec
 * @param object $data
 * @param object $group
 */
function tool_cohortfromcourse_group_save($oldrec, $data, $group) {
    global $DB, $COURSE;

    $cohortname = $data->name.' ('.$group->name.')';
    $cohortidnumber = $data->idnumber.'_'.$group->name;
    $data->name = $cohortname;
    $data->idnumber = $cohortidnumber;

    if (is_null($oldrec)) {
        unset($data->id);
        unset($data->roles);

        $data->cohortid = cohort_add_cohort($data);
    } else {
        $oldrec->timemodified = time();
        $oldrec->description = $data->description;
        $oldrec->idnumber = $data->idnumber;
        cohort_update_cohort($data);
        $data->cohortid = $oldrec->id;
    }

    // Now update members.
    $sql = '
        SELECT DISTINCT
            ue.userid as userid
        FROM
            {user_enrolments} ue,
            {enrol} e,
            {groups_members} gm,
            {groups} g
        WHERE
            ue.enrolid = e.id AND
            e.status = 0 AND
            ue.status = 0 AND
            ue.userid = gm.userid AND
            gm.groupid = g.id AND
            g.name = ? AND
            g.courseid = e.courseid AND
            e.courseid = ?';
    $params[] = $group->name;
    $params[] = $COURSE->id;
    $members = $DB->get_records_sql($sql, $params);

    // Scan and register old members.
    $oldmemberkeys = [];
    $oldmemberreg = [];
    if ($oldmembers = $DB->get_records('cohort_members', ['cohortid' => $data->cohortid])) {
        foreach ($oldmembers as $om) {
            $oldmemberkeys[] = $om->userid;
            $oldmemberreg[$om->userid] = true;
        }
    }

    if ($members) {
        // Add missing members and unregister them from old members.
        foreach ($members as $m) {
            if (!in_array($m->userid, $oldmemberkeys)) {
                cohort_add_member($data->cohortid, $m->userid);
                unset($oldmemberreg[$m->userid]);
            }
        }
    }

    // Remove outgoing users.
    if (!empty($oldmemberreg)) {
        foreach (array_keys($oldmemberreg) as $omid) {
            cohort_remove_member($data->cohortid, $omid);
        }
    }
}
