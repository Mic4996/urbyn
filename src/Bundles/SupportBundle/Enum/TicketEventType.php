<?php

namespace App\Bundles\SupportBundle\Enum;

/**
 * Define os tipos de eventos que podem ocorrer num ticket de suporte.
 * Estes eventos são guardados na entidade TicketEvent e usados para sincronizar o chat.
 */
enum TicketEventType: string
{
    /** Um nova mensagem foi adicionada ao ticket. */
    case MESSAGE_CREATED = 'message_created';

    /** Uma mensagem existente foi editada. */
    case MESSAGE_EDITED = 'message_edited';

    /** Uma mensagem existente foi apagada. */
    case MESSAGE_DELETED = 'message_deleted';

    /** O status geral do ticket foi alterado (ex: de aberto para resolvido). */
    case STATUS_CHANGED = 'status_changed';

    /** Um administrador foi atribuído ao ticket. */
    case ADMIN_ASSIGNED = 'admin_assigned';

    // case ATTACHMENT_ADDED = 'attachment_added';
}
