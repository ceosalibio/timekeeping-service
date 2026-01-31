<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\LeaveType;


class LeaveTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        LeaveType::insert([
            [
                'type' => 'VL',
                'name' => 'VACATION LEAVE',
                'description' => 'Vacation leave refers to leave of absence granted to officials and employees for personal reasons, the approval of which is contingent upon the necessities of the service.',
            ],
            [
                'type' => 'SL',
                'name' => 'SICK LEAVE',
                'description' => 'Sick leave refers to leave of absence granted to officials and employees due to illness or medical reasons.',
            ],

            [
                'type' => 'PL',
                'name' => 'PATERNITY LEAVE',
                'description' => '	Paternity leave refers to the privilege granted to a married male employee allowing him not to report for work for seven (7) days while continuing to earn the compensation therefor, on the condition that his legitimate spouse has delivered a child or suffered a miscarriage, for purposes of enabling him to effectively lend care and support to his wife before, during and after childbirth as the case may be and assist in caring for his newborn child.',
            ],
            [
                'type' => 'ML',
                'name' => 'MATERNITY LEAVE - 105 DAYS',
                'description' => '',
            ],
            [
                'type' => 'STUDY LEAVE',
                'name' => 'STUDY LEAVE',
                'description' => "	The beneficiaries of such leave shall be selected based on the following requirements: 1. The official/employee must have a bachelors degree that requires the passing of the bar or a board licensure examination for the practice of profession. 2. The profession or field of study to be pursued must be relevant to the agency's mandate, or to the duties and responsibilities of the concerned official or employee, as determined by the agency head. 3. The employee must have rendered at least two (2) years of service with at least a very satisfactory performance for the last two rating periods immediately preceding the application. 4. The employee must have no pending administrative and/or criminal charges. 5. The employee must not have any current foreign or local scholarship grant. 6. The employee must have fulfilled the service obligation of any previous training/scholarship/study leave grant. 7. The employee must have a permanent appointment.",
            ],
            [
                'type' => 'SP',
                'name' => 'SPECIAL PRIVILEGE LEAVE',
                'description' => '',
            ],
            [
                'type' => 'WFH',
                'name' => 'WORK FROM HOME',
                'description' => '',
            ],
            [
                'type' => 'LM',
                'name' => 'MONETIZATION OF LEAVE CREDITS',
                'description' => '',
            ],
            [
                'type' => 'BL',
                'name' => 'MOURNING LEAVE',
                'description' => '',
            ],
            [
                'type' => 'ML60',
                'name' => 'MATERNITY LEAVE - 60 DAYS',
                'description' => '',
            ],
            [
                'type' => 'COVID-19',
                'name' => 'QUARANTINE LEAVE',
                'description' => '',
            ],
            [
                'type' => 'ADOPTION',
                'name' => 'ADOPTION LEAVE',
                'description' => '',
            ],
            [
                'type' => 'SOLO',
                'name' => 'SOLO PARENT LEAVE - 7 DAYS',
                'description' => '•	Shall meet the agency’s internal requirements, if any;
                                    •	Contract between the agency head or authorized representative and the employee concerned.',
            ],
            [
                'type' => 'CAL',
                'name' => 'SPECIAL EMERGENCY (CALAMITY LEAVE)',
                'description' => "The application shall be accompanied by a medical certificate filled out by the proper medical authorities, e.g. the attending surgeon accompanied by a clinical summary reflecting the gynecological disorder which shall be addressed or was addressed by the said surgery; the histopathological report; the operative technique used for the surgery; the duration of the surgery including the peri-operative period (period of confinement around surgery); as well as the employees estimated period of recuperation for the same.",
            ],
            [
                'type' => 'CO',
                'name' => 'COMPENSATORY OFF',
                'description' => "Compensatory Off refers to the number of hours (not less than 4 hours) or days an employee is excused from reporting for work with full pay and benefits. It is a non-monetary benefit provided to an employee in lieu of overtime pay. The C.O maybe availed of in blocks of four or eight hours tantamount to half day or full day leave from work. The employee must first obtain approval from the head of the agency/authorized official regarding the schedule of availment of C.O In the exigency of the service, however, the scheduled Compensatory Off may be recalled and subsequently rescheduled by the Head of the Office/authorized official within the year.",
            ],
            [
                'type' => 'TP',
                'name' => 'TERMINAL PAY',
                'description' => '',
            ],

        ]);
    }
}
