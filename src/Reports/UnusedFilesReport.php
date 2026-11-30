<?php

namespace RobIngram\SilverStripe\UnusedFileReport\Reports;

use Override;
use SilverStripe\Core\Convert;
use SilverStripe\Reports\Report;
use SilverStripe\Security\Member;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\GridField\GridFieldDeleteAction;
use SilverStripe\Assets\File;
use SilverStripe\Control\Controller;
use SilverStripe\AssetAdmin\Controller\AssetAdmin;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\ORM\FieldType\DBField;

/**
 * Create a report on the files that have been flagged as potentially unused
 *
 * @author Rob Ingram <robert.ingram@ccc.govt.nz>
 * @package Reports
 */
class UnusedFilesReport extends Report
{
    #[Override]
    public function title()
    {
        return 'Unused Files Report';
    }

    #[Override]
    public function description()
    {
        return DBField::create_field(
            'HTMLText',
            'This report contains <strong>potentially</strong> unused files. Please check with the owner before deleting any of these files.',
        );
    }

    #[Override]
    public function columns()
    {
        return [
            'ID' => 'File ID',
            'Created' => [
                'title' => 'Created',
                'casting' => 'Date->Nice',
            ],
            'LastEdited' => [
                'title' => 'Last Edited',
                'casting' => 'Date->Ago',
            ],
            'Name' => [
                'title' => 'File',
                'formatting' => fn ($value, $item) => sprintf(
                    "<a href='%s' target=\"_blank\">%s</a>",
                    Controller::join_links(singleton(AssetAdmin::class)->Link('EditForm'), 'field/File/item', $item->ID, 'edit'),
                    Convert::raw2xml($value),
                ),
            ],
            'FileSize' => [
                'title' => 'File size',
                'formatting' => fn ($value, $item) => $item->getSize(),
            ],
            'FileName' => 'Location',
            'ClassName' => 'Type',
            'OwnerID' => [
                'title' => 'OwnerID',
                'formatting' => function ($value, $item) {
                    if ($item->OwnerID > 0) {
                        $owner = Member::get()->byID($item->OwnerID);
                        return $owner = (isset($owner) ? $owner->getName() : 'Deleted');
                    }

                    return $value;
                },
            ],
            'Version' => 'Version',
        ];
    }

    public function getColumns()
    {
        return $this->columns();
    }

    public function summaryFields()
    {
        return $this->columns();
    }

    public function sortColumns()
    {
        return array_keys($this->columns());
    }

    public function sourceRecords($params = [], $sort = null, $limit = null)
    {
        $where = false;

        if (isset($params['FileType']) && $params['FileType'] == 'File') {
            $where = "File.ClassName = 'SilverStripe\\\\Assets\\\\File'";
        } elseif (isset($params['FileType']) && $params['FileType'] == 'Image') {
            $where = "File.ClassName = 'SilverStripe\\\\Assets\\\\Image'";
        }


        $files = File::get()
            ->innerJoin('UnusedFileReportDB', '"File"."ID" = "UnusedFileReportDB"."FileID"');

        if (isset($params['Title'])) {
            $files = $files->filter(['Title:PartialMatch:nocase' => $params['Title']]);
        }

        if ($where) {
            $files = $files->where($where);
        }

        $this->extend('updateSourceRecords', $files, $params);

        return $files;
    }

    public function parameterFields()
    {
        return FieldList::create(TextField::create('Title', 'File name'), DropdownField::create('FileType', 'File type', [
            'All' => 'All',
            'File' => 'Files Only',
            'Image' => 'Images Only',
        ]));
    }

    #[Override]
    public function getReportField()
    {
        $field = parent::getReportField();

        if ($config = $field->getConfig()) {
            $config->addComponent(GridFieldDeleteAction::create());
            // $config->addComponent(new VersionedGridFieldState());
            $dataColumns = $config->getComponentByType(GridFieldDataColumns::class);
            // Show the flags against a specific column (e.g. if you don't have a Title column)
            $dataColumns->setColumnsForStatusFlag(['Name']);
        }

        return $field;
    }
}
