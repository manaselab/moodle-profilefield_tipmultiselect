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
 * Multiselect (shared options) profile field.
 *
 * @package    profilefield_tipmultiselect
 * @copyright  2026 3iPunt (contacte@tresipunt.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_tipmultiselect\api;

/**
 * Multiselect profile field fed by a local_tipmultiselect option category.
 *
 * The bound category id lives in the field definition param1. Selected
 * option ids are stored as a comma-wrapped CSV string (e.g. ",3,7,12,")
 * encoded and decoded through the local_tipmultiselect API.
 *
 * @package    profilefield_tipmultiselect
 * @copyright  2026 3iPunt (contacte@tresipunt.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class profile_field_tipmultiselect extends profile_field_base {
    /** @var string[] Options offered by the field, indexed by option id. */
    public array $options = [];

    /**
     * Constructor: loads the category options.
     *
     * Options that are hidden (or no longer exist in the category) but are
     * part of the stored selection are added to the list, so an unrelated
     * profile save never silently drops them.
     *
     * @param int         $fieldid   Field definition id.
     * @param int         $userid    User id.
     * @param object|null $fielddata Preloaded field data, if any.
     */
    public function __construct($fieldid = 0, $userid = 0, $fielddata = null) {
        parent::__construct($fieldid, $userid, $fielddata);

        $categoryid = (int) ($this->field->param1 ?? 0);
        $this->options = $categoryid > 0 ? api::get_options($categoryid) : [];

        $storedids = api::decode_ids($this->data);
        $missing = array_diff($storedids, array_keys($this->options));
        if ($missing !== []) {
            $this->options += api::get_option_names($missing);
        }
    }

    /**
     * Adds the autocomplete element to the profile edit form.
     *
     * @param  MoodleQuickForm $mform The form.
     * @return void
     */
    public function edit_field_add($mform) {
        $mform->addElement(
            'autocomplete',
            $this->inputname,
            format_string($this->field->name, true, ['context' => context_system::instance()]),
            $this->options,
            ['multiple' => true]
        );
    }

    /**
     * Converts the submitted option ids into the stored CSV value.
     *
     * Forged ids and ids from other categories are discarded; hidden
     * options that exist in the category are kept.
     *
     * @param  mixed    $data       Submitted value (array of ids from the autocomplete).
     * @param  stdClass $datarecord The record that will be saved.
     * @return string The comma-wrapped CSV value to store.
     */
    public function edit_save_data_preprocess($data, $datarecord) {
        $ids = is_array($data) ? $data : api::decode_ids((string) $data);
        $categoryid = (int) ($this->field->param1 ?? 0);
        return api::encode_ids(api::validate_ids($categoryid, $ids));
    }

    /**
     * Loads the stored CSV value as an array of ids for the form element.
     *
     * @param  stdClass $user The user object passed to the form.
     * @return void
     */
    public function edit_load_user_data($user) {
        $user->{$this->inputname} = api::decode_ids($this->data);
    }

    /**
     * Hard freezes the field if locked, keeping the stored selection.
     *
     * @param  MoodleQuickForm $mform The form.
     * @return void
     */
    public function edit_field_set_locked($mform) {
        if (!$mform->elementExists($this->inputname)) {
            return;
        }
        if ($this->is_locked() && !has_capability('moodle/user:update', context_system::instance())) {
            $mform->hardFreeze($this->inputname);
            $mform->setConstant($this->inputname, api::decode_ids($this->data));
        }
    }

    /**
     * Renders the stored selection as formatted option names.
     *
     * @return string Comma-separated option names in the current language.
     */
    public function display_data() {
        $names = api::get_option_names(api::decode_ids($this->data));
        return implode(', ', $names);
    }

    /**
     * Converts external data (e.g. CSV upload) into submittable ids.
     *
     * Accepts a comma-separated list of option ids.
     *
     * @param  string $value The external value.
     * @return array|null Array of ids, or null when empty.
     */
    public function convert_external_data($value) {
        $ids = api::decode_ids((string) $value);
        return $ids === [] ? null : $ids;
    }

    /**
     * Returns the field type and null properties for external validation.
     *
     * @return array The param type and null property.
     */
    public function get_field_properties() {
        return [PARAM_TEXT, NULL_NOT_ALLOWED];
    }
}
