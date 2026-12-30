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
 * @author     Valery Fremaux (valery.fremaux@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @copyright 2015 Valery Fremaux
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

require_once($CFG->libdir.'/formslib.php');

/**
 * Export To Cohort Form class.
 */
class Export_To_Cohort_Form extends moodleform {

    /**
     * Form definition.
     */
    public function definition() {
        global $DB, $COURSE;

        $currentcatcontext = context_coursecat::instance($COURSE->category);
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mycats = $this->get_category_options($currentcatcontext->id);

        $mform->addElement('select', 'contextid', get_string('exportcontext', 'tool_cohortfromcourse'), $mycats);
        $mform->addHelpButton('contextid', 'coursecohort', 'tool_cohortfromcourse');

        $rolesallowed = get_roles_for_contextlevels(CONTEXT_COURSE);
        $coursecontext = context_course::instance($COURSE->id);
        $roles = [];
        foreach (array_values($rolesallowed) as $roleid) {
            $fixedrole = $DB->get_record('role', ['id' => $roleid]);
            if ($fixedrole) {
                $roles[$roleid] = $fixedrole;
            }
        }
        $fixedroles = role_fix_names($roles, $coursecontext, ROLENAME_ALIAS, true);
        $select = $mform->addElement('select', 'roles', get_string('rolestoexport', 'tool_cohortfromcourse'), $fixedroles);
        $select->setMultiple(true);

        $mform->addElement('checkbox', 'coursecohort', get_string('coursecohort', 'tool_cohortfromcourse'));
        $mform->addHelpButton('coursecohort', 'coursecohort', 'tool_cohortfromcourse');
        $mform->setDefault('coursecohort', true);

        if ($DB->count_records('groups', ['courseid' => $COURSE->id])) {
            $mform->addElement('checkbox', 'groupscohorts', get_string('groupscohorts', 'tool_cohortfromcourse'));
            $mform->addHelpButton('groupscohorts', 'groupscohorts', 'tool_cohortfromcourse');
        } else {
            $mform->addElement('hidden', 'groupscohorts', false);
        }

        $mform->addElement('text', 'name', get_string('name', 'tool_cohortfromcourse'));
        $mform->setType('name', PARAM_CLEANHTML);

        $mform->addElement('text', 'idnumber', get_string('idnumber', 'tool_cohortfromcourse'));
        $mform->setType('idnumber', PARAM_TEXT);

        $mform->addElement('textarea', 'description', get_string('description'));
        $mform->setType('description', PARAM_CLEANHTML);

        $this->add_action_buttons(true);
    }

    /**
     * Form validation.
     * @param object $data
     * @param array $files
     * @return mixed
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function validation($data, $files = null) {
        global $DB;

        $errors = null;

        if (empty($data['name'])) {
            $errors['name'] = get_string('erroremptyname', 'tool_cohortfromcourse');
        }

        if (empty($data['coursecohort']) && empty($data['groupscohorts'])) {
            $errors['coursecohort'] = get_string('oneofisneeded', 'tool_cohortfromcourse');
            $errors['groupscohorts'] = get_string('oneofisneeded', 'tool_cohortfromcourse');
        }

        if (!empty($data['idnumber'])) {
            $oldrec = $DB->get_record('cohort', ['name' => $data['name']]);
            if ($oldrec) {
                $oldrecwithidnumber = $DB->get_record('cohort', ['idnumber' => $data['idnumber']]);
                if ($oldrecwithidnumber) {
                    if ($oldrec->id != $oldrecwithidnumber) {
                        $errors['idnumber'] = get_string('erroridnumbercollision', 'tool_cohortfromcourse');
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Get category options.
     * @param int $currentcontextid
     * @return mixed
     */
    protected function get_category_options($currentcontextid) {
        $displaylist = core_course_category::make_categories_list('moodle/cohort:manage');
        $options = [];
        $syscontext = context_system::instance();
        if (has_capability('moodle/cohort:manage', $syscontext)) {
            $options[$syscontext->id] = $syscontext->get_context_name();
        }
        foreach ($displaylist as $cid => $name) {
            $context = context_coursecat::instance($cid);
            $options[$context->id] = $name;
        }
        // Always add current - this is not likely, but if the logic gets changed it might be a problem.
        if (!isset($options[$currentcontextid])) {
            $context = context::instance_by_id($currentcontextid, MUST_EXIST);
            $options[$context->id] = $syscontext->get_context_name();
        }
        return $options;
    }
}

/**
 * Confirm Form class.
 */
class Confirm_Form extends moodleform {

    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'name');
        $mform->setType('name', PARAM_TEXT);
        $mform->addElement('hidden', 'description');
        $mform->setType('description', PARAM_CLEANHTML);
        $mform->addElement('hidden', 'idnumber');
        $mform->setType('idnumber', PARAM_INT);
        $mform->addElement('hidden', 'coursecatcohort');
        $mform->setType('coursecatcohort', PARAM_BOOL);
        $mform->addElement('hidden', 'groupscohorts');
        $mform->setType('groupscohorts', PARAM_BOOL);
        $mform->addElement('hidden', 'roles');
        $mform->setType('roles', PARAM_TEXT);
        $mform->addElement('hidden', 'contextid');
        $mform->setType('contextid', PARAM_INT);

        $this->add_action_buttons(true, get_string('confirm', 'tool_cohortfromcourse'));
    }
}
