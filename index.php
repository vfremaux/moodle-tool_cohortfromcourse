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
 * Cohort importer from course enrolled users
 *
 * @package    tool_cohortfromcourse
 * @version    moodle 2.x
 * @author     Valery Fremaux (valery.fremaux@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

require_once('../../../config.php');
require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->dirroot.'/admin/tool/cohortfromcourse/lib.php');
require_once($CFG->dirroot.'/admin/tool/cohortfromcourse/export_forms.php');

// page parameters
$id = required_param('id', PARAM_INT);

if (!$course = $DB->get_record('course', array('id' => $id))) {
    print_error('coursemisconf');
}

$url = new moodle_url('/admin/tool/cohortfromcourse/index.php', array('id' => $id));
require_login($course);

$systemcontext = context_system::instance();
$context = context_course::instance($course->id);

// Check if any of system related or course related capability.
if (!has_capability('tool/cohortfromcourse:exporttosystemcontext', $systemcontext)) {
    require_capability('tool/cohortfromcourse:exporttomycontexts', $context);
}

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->set_heading(get_string('pluginname', 'tool_cohortfromcourse'));

$mform = new Export_To_Cohort_Form();

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', array('id' => $id)));
}

if ($data = $mform->get_data()) {

    $cohortname = $data->name;
    $cohortidnumber = $data->idnumber;

    $hascoursecohort = $oldrec = $DB->get_record('cohort', array('name' => $cohortname));
    $hasgroupcohorts = false;

    if (!empty($data->groupscohorts)) {
        $groups = groups_get_all_groups($course->id);

        if (!empty($groups)) {
            foreach ($groups as $group) {
                $groupname = $cohortname .' ('.$group->name.')';
                if ($oldgrouprec = $DB->get_record('cohort', array('name' => $groupname))) {
                    $hasgroupcohorts = true;
                }
            }
        }
    }

    if ($hascoursecohort || $hasgroupcohorts) {
        $form = new Confirm_Form(new moodle_url('/admin/tool/cohortfromcourse/update.php'));
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('exporttocohort', 'tool_cohortfromcourse'));

        echo $OUTPUT->notification(get_string('someexist', 'tool_cohortfromcourse'));

        $data->roles = implode(',', $data->roles);
        $form->set_data($data);
        $form->display();
        echo $OUTPUT->footer();
        exit;
    }

    echo $OUTPUT->header();

    if (!empty($data->coursecohort)) {
        $cohortdata = clone($data);
        tool_cohortfromcourse_save(null, $cohortdata);
    }

    if (!empty($data->groupscohorts)) {
        echo "<pre>";
        foreach ($groups as $group) {
            echo "Generating for group $group->name\n";
            $cohortdata = clone($data);
            tool_cohortfromcourse_group_save(null, $cohortdata, $group);
        }
        echo "</pre>";
    }

    echo $OUTPUT->notification(get_string('cohortexported', 'tool_cohortfromcourse'), 'success');

    if (has_capability('moodle/cohort:view', context_system::instance())) {
        $buttonurl = new moodle_url('/cohort/index.php');
        echo $OUTPUT->single_button($buttonurl, get_string('viewcohorts', 'tool_cohortfromcourse'));
    }
    $buttonurl = new moodle_url('/course/view.php', array('id' => $id));
    echo $OUTPUT->single_button($buttonurl, get_string('backtocourse', 'tool_cohortfromcourse'));
    echo $OUTPUT->footer();
    exit;
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('exporttocohort', 'tool_cohortfromcourse'));
// Todo extends to all evaluated roles based on config definitions
$studentroleid = $DB->get_field('role', 'id', array('shortname' => 'student'));
$defaults = new StdClass();
$defaults->roles = array($studentroleid);
$defaults->id = $id;
$mform->set_data($defaults);
$mform->display();
echo $OUTPUT->footer();