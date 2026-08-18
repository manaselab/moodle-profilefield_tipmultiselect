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
 * Multiselect (shared options) profile field definition.
 *
 * @package    profilefield_tipmultiselect
 * @copyright  2026 3iPunt (contacte@tresipunt.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_tipmultiselect\api;

/**
 * Definition class for the multiselect profile field.
 *
 * Adds one required setting: the local_tipmultiselect option category
 * (stored in param1). The category cannot be changed once the field
 * has stored data.
 *
 * @package    profilefield_tipmultiselect
 * @copyright  2026 3iPunt (contacte@tresipunt.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class profile_define_tipmultiselect extends profile_define_base {
    /**
     * Adds the category setting to the field definition form.
     *
     * @param  MoodleQuickForm $form The form.
     * @return void
     */
    public function define_form_specific($form) {
        // This field type has no default value, but profile_save_field()
        // reads $data->defaultdata unconditionally: always submit it empty.
        $form->addElement('hidden', 'defaultdata', '');
        $form->setType('defaultdata', PARAM_RAW);

        $categories = api::get_categories();
        $form->addElement(
            'select',
            'param1',
            get_string('categoryid', 'profilefield_tipmultiselect'),
            ['' => get_string('choosedots')] + $categories
        );
        $form->setType('param1', PARAM_INT);
        $form->addHelpButton('param1', 'categoryid', 'profilefield_tipmultiselect');

        $fieldid = optional_param('id', 0, PARAM_INT);
        if ($fieldid > 0 && self::field_has_data($fieldid)) {
            global $DB;
            $current = (int) $DB->get_field('user_info_field', 'param1', ['id' => $fieldid]);
            $form->hardFreeze('param1');
            $form->setConstant('param1', $current);
        }
    }

    /**
     * Validates the category setting.
     *
     * @param  array|stdClass $data  Submitted data.
     * @param  array          $files Submitted files.
     * @return array Validation errors indexed by field name.
     */
    public function define_validate_specific($data, $files) {
        global $DB;

        $errors = [];
        $data = (object) $data;

        $categoryid = (int) ($data->param1 ?? 0);
        if ($categoryid <= 0 || !array_key_exists($categoryid, api::get_categories())) {
            $errors['param1'] = get_string('errorcategoryrequired', 'profilefield_tipmultiselect');
            return $errors;
        }

        if (!empty($data->id) && self::field_has_data((int) $data->id)) {
            $current = (int) $DB->get_field('user_info_field', 'param1', ['id' => $data->id]);
            if ($current > 0 && $current !== $categoryid) {
                $errors['param1'] = get_string('errorcategorylocked', 'profilefield_tipmultiselect');
            }
        }

        return $errors;
    }

    /**
     * Checks whether a field definition already has stored user data.
     *
     * @param  int $fieldid Field definition id.
     * @return bool True if any non-empty value is stored for the field.
     */
    private static function field_has_data(int $fieldid): bool {
        global $DB;

        return $DB->record_exists_select(
            'user_info_data',
            "fieldid = :fieldid AND data <> ''",
            ['fieldid' => $fieldid]
        );
    }
}
