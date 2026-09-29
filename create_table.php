<?php
/**
 * ProShell ERP – create_table.php
 *
 * DISABLED – Foundation Cleanup (v1.1.0)
 *
 * This script previously created the old paper_rolls table from the
 * pre-reset architecture.  The old paper_rolls table has been removed
 * from the foundation schema.
 *
 * The new paper_rolls table will be created as part of the
 * Paper Roll Registry module task, with the schema agreed
 * with the client before implementation.
 *
 * Do NOT run this file.
 */

http_response_code(410);
echo 'This script is disabled. '
   . 'The paper_rolls table from the old architecture has been removed. '
   . 'A new Paper Roll Registry schema will be introduced in the next module task.';
