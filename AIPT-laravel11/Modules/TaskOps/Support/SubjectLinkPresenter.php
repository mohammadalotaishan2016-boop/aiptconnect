<?php

namespace Modules\TaskOps\Support;

use Illuminate\Database\Eloquent\Model;

class SubjectLinkPresenter
{
    /**
     * @return array{label: string, url: ?string}
     */
    public static function present(?Model $subject): array
    {
        if (! $subject) {
            return ['label' => '—', 'url' => null];
        }

        $class = $subject::class;

        if ($class === \App\Models\TradeMarkTicket::class) {
            $name = $subject->trademark_name ?? ('TM #'.$subject->getKey());

            return [
                'label' => 'Trademark: '.$name,
                'url' => route('trademarkstkts.show', $subject->getKey()),
            ];
        }

        if ($class === \Modules\Patent\Entities\PatentTicket::class) {
            $title = $subject->application_title ?? ('Patent #'.$subject->getKey());

            return [
                'label' => 'Patent: '.$title,
                'url' => route('patent.applications.edit', $subject->getKey()),
            ];
        }

        if ($class === \Modules\Secretary\Entities\SecretaryTicket::class) {
            $ref = $subject->ticket_number ?? $subject->getKey();

            return [
                'label' => 'Secretary ticket: '.$ref,
                'url' => route('secretary.tickets.show', $subject->getKey()),
            ];
        }

        if ($class === \Modules\Litigation\Entities\LiCases::class) {
            return [
                'label' => 'Litigation case #'.$subject->getKey(),
                'url' => route('litigation.cases.edit', $subject->getKey()),
            ];
        }

        return [
            'label' => class_basename($class).' #'.$subject->getKey(),
            'url' => null,
        ];
    }
}
