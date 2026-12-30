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
 * This script handles the report generation in batch task for a single group.
 * It will produce a group Excel worksheet report that is pushed immediately to output
 * for downloading by a batch agent. No file is stored into the system.
 * groupid must be provided.
 * This script should be sheduled in a CURL call stack or a multi_CURL parallel call.
 * @package tool_cohortfromcourse
 * @copyright 2015 Valery Fremaux
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

require_once('../../../config.php');
require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->dirroot.'/admin/tool/cohortfromcourse/lib.php');
require_once($CFG->dirroot.'/admin/tool/cohortfromcourse/export_forms.php');

// Page parameters.
$id = required_param('id', PARAM_INT);

if (!$course = $DB->get_record('course', ['id' => $id])) {
    throw new moodle_exception('coursemisconf');
}

$url = new moodle_url('/admin/tool/cohortfromcourse/update.php', ['id' => $id]);

// Security.

require_login($course);
$systemcontext = context_system::instance();
$context = context_course::instance($id);
if (!has_capability('tool/cohortfromcourse:exporttosystemcontext', $systemcontext)) {
    require_capability('tool/cohortfromcourse:exporttomycontexts', $context);
}

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->set_heading(get_string('pluginname', 'tool_cohortfromcourse'));

// Header.
$mform = new Confirm_Form();

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $id]));
}

if ($data = $mform->get_data()) {

    $data->roles = explode(',', $data->roles);

    if (!empty($data->coursecohort)) {
        if ($oldrec = $DB->get_record('cohort', ['name' => $data->name])) {
            // We test it again in case cohort has disapeared in the meanwhile.
            $cohortdata = clone($data);
            tool_cohortfromcourse_save($oldrec, $cohortdata);
        } else {
            // And thus we create it back.
            $cohortdata = clone($data);
            tool_cohortfromcourse_save(null, $cohortdata);
        }
    }

    if (!empty($data->groupscohorts)) {
        $groups = groups_get_all_groups($course->id);
        if (!empty($groups)) {
            foreach ($groups as $group) {
                $groupname = $data->name.' ('.$group->name.')';
                if ($oldrec = $DB->get_record('cohort', ['name' => $groupname])) {
                    // We test it again in case cohort has disapeared in the meanwhile.
                    $cohortdata = clone($data);
                    tool_cohortfromcourse_group_save($oldrec, $cohortdata, $group);
                } else {
                    // And thus we create it back.
                    $cohortdata = clone($data);
                    tool_cohortfromcourse_group_save(null, $cohortdata, $group);
                }
            }
        }
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('exporttocohort', 'tool_cohortfromcourse'));
    if (has_capability('moodle/cohort:view', context_system::instance())) {
        $buttonurl = new moodle_url('/cohort/index.php');
        echo $OUTPUT->single_button($buttonurl, get_string('viewcohorts', 'tool_cohortfromcourse'));
    }
    $buttonurl = new moodle_url('/course/view.php', ['id' => $id]);
    echo $OUTPUT->single_button($buttonurl, get_string('backtocourse', 'tool_cohortfromcourse'));
    echo $OUTPUT->footer();
    exit;
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('exporttocohort', 'tool_cohortfromcourse'));
$mform->display();
echo $OUTPUT->footer();
