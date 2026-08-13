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
 * Tests for the multiselect profile field.
 *
 * @package    profilefield_tipmultiselect
 * @copyright  2026 3iPunt (contacte@tresipunt.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace profilefield_tipmultiselect;

use advanced_testcase;
use local_tipmultiselect\api;
use PHPUnit\Framework\Attributes\CoversClass;
use profile_field_tipmultiselect;
use stdClass;

/**
 * Tests for {@see profile_field_tipmultiselect}.
 *
 * @package    profilefield_tipmultiselect
 * @copyright  2026 3iPunt (contacte@tresipunt.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(profile_field_tipmultiselect::class)]
final class field_test extends advanced_testcase {
    /**
     * Loads the legacy profile field classes.
     *
     * @return void
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/user/profile/lib.php');
        require_once($CFG->dirroot . '/user/profile/field/tipmultiselect/field.class.php');
    }

    /**
     * Creates an option category, a profile field bound to it and some options.
     *
     * @return array [field id, category model, option models array].
     */
    private function create_fixture(): array {
        global $DB;

        $generator = $this->getDataGenerator()->get_plugin_generator('local_tipmultiselect');
        $category = $generator->create_category();
        $options = [
            $generator->create_option(['categoryid' => $category->id, 'name' => 'One']),
            $generator->create_option(['categoryid' => $category->id, 'name' => 'Two']),
            $generator->create_option(['categoryid' => $category->id, 'name' => 'Three']),
        ];

        $profilecategoryid = $DB->insert_record('user_info_category', (object) [
            'name' => 'Other fields',
            'sortorder' => 1,
        ]);
        $fieldid = $DB->insert_record('user_info_field', (object) [
            'shortname' => 'interests',
            'name' => 'Interests',
            'datatype' => 'tipmultiselect',
            'description' => '',
            'descriptionformat' => FORMAT_HTML,
            'categoryid' => $profilecategoryid,
            'sortorder' => 1,
            'required' => 0,
            'locked' => 0,
            'visible' => 2,
            'forceunique' => 0,
            'signup' => 0,
            'defaultdata' => '',
            'defaultdataformat' => FORMAT_HTML,
            'param1' => (string) $category->id,
        ]);

        return [(int) $fieldid, $category, $options];
    }

    /**
     * Saving submitted ids stores the comma-wrapped CSV and loads back as an array.
     */
    public function test_save_and_load_round_trip(): void {
        global $DB;
        $this->resetAfterTest();

        [$fieldid, , $options] = $this->create_fixture();
        $user = $this->getDataGenerator()->create_user();

        $usernew = (object) [
            'id' => $user->id,
            'profile_field_interests' => [$options[0]->id, $options[2]->id],
        ];
        profile_save_data($usernew);

        $stored = $DB->get_field('user_info_data', 'data', ['fieldid' => $fieldid, 'userid' => $user->id]);
        $this->assertSame(",{$options[0]->id},{$options[2]->id},", $stored);

        $field = new profile_field_tipmultiselect($fieldid, $user->id);
        $formuser = new stdClass();
        $field->edit_load_user_data($formuser);
        $this->assertSame([$options[0]->id, $options[2]->id], $formuser->profile_field_interests);
    }

    /**
     * Forged ids and ids from another category are discarded on save.
     */
    public function test_forged_ids_are_discarded(): void {
        global $DB;
        $this->resetAfterTest();

        [$fieldid, , $options] = $this->create_fixture();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_tipmultiselect');
        $othercategory = $generator->create_category();
        $foreign = $generator->create_option(['categoryid' => $othercategory->id]);
        $user = $this->getDataGenerator()->create_user();

        $usernew = (object) [
            'id' => $user->id,
            'profile_field_interests' => [$options[1]->id, $foreign->id, 999999],
        ];
        profile_save_data($usernew);

        $stored = $DB->get_field('user_info_data', 'data', ['fieldid' => $fieldid, 'userid' => $user->id]);
        $this->assertSame(",{$options[1]->id},", $stored);
    }

    /**
     * display_data() renders the formatted option names.
     */
    public function test_display_data(): void {
        $this->resetAfterTest();

        [$fieldid, , $options] = $this->create_fixture();
        $user = $this->getDataGenerator()->create_user();

        profile_save_data((object) [
            'id' => $user->id,
            'profile_field_interests' => [$options[0]->id, $options[1]->id],
        ]);

        $field = new profile_field_tipmultiselect($fieldid, $user->id);
        $this->assertSame('One, Two', $field->display_data());
    }

    /**
     * A stored option that is later hidden keeps being offered and survives a re-save.
     */
    public function test_hidden_stored_option_is_preserved(): void {
        global $DB;
        $this->resetAfterTest();

        [$fieldid, , $options] = $this->create_fixture();
        $user = $this->getDataGenerator()->create_user();

        profile_save_data((object) [
            'id' => $user->id,
            'profile_field_interests' => [$options[0]->id, $options[1]->id],
        ]);

        // Hide the first stored option afterwards.
        $options[0]->visible = 0;
        $options[0]->save();

        // The field still offers it (so the form does not drop it) and displays it.
        $field = new profile_field_tipmultiselect($fieldid, $user->id);
        $this->assertArrayHasKey($options[0]->id, $field->options);
        $this->assertSame('One, Two', $field->display_data());

        // Re-saving the same selection keeps the hidden option.
        profile_save_data((object) [
            'id' => $user->id,
            'profile_field_interests' => [$options[0]->id, $options[1]->id],
        ]);
        $stored = $DB->get_field('user_info_data', 'data', ['fieldid' => $fieldid, 'userid' => $user->id]);
        $this->assertSame(",{$options[0]->id},{$options[1]->id},", $stored);
    }

    /**
     * An empty selection stores an empty string.
     */
    public function test_empty_selection(): void {
        global $DB;
        $this->resetAfterTest();

        [$fieldid] = $this->create_fixture();
        $user = $this->getDataGenerator()->create_user();

        profile_save_data((object) [
            'id' => $user->id,
            'profile_field_interests' => [],
        ]);

        $stored = $DB->get_field('user_info_data', 'data', ['fieldid' => $fieldid, 'userid' => $user->id]);
        $this->assertSame('', $stored);

        $field = new profile_field_tipmultiselect($fieldid, $user->id);
        $this->assertSame('', $field->display_data());
    }
}
