<?php 

namespace App\Service\Stripe;

use App\Entity\Card;
use App\Entity\User;
use App\Repository\CardRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class CardService {

    public function __construct(
        private readonly CardRepository $cardRepository,
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Obtem o cartão pelo payment method id 
     * 
     * @param string $cardId
     * @return null|Card
     */
    private function getCardByCardId(string $cardId): ?Card {
        return $this->cardRepository->findOneBy(['cardId' => $cardId]);
    }

    /**
     * Reseta o cartão padrão de um usuário, exceto o cartão especificado.
     * 
     * @param User $user O usuário cujo cartão padrão deve ser resetado.
     * @param string $exceptCardId O ID do cartão que não deve ser resetado.
     * @return void
     */
    public function resetDefaultCardsExcept(User $user, string $exceptCardId): void
    {
        foreach ($user->getCards() as $card) {
            if ($card->isDefaultCard() && $card->getCardId() !== $exceptCardId) {
                $card->setDefaultCard(false);
                $this->updateCard($card);
            }
        }
    }

    /**
     * Remove um cartão do banco de dados.
     * 
     * @param string $cardId ID do cartão a ser removido.
     * - O ID do cartão é o mesmo que o ID do método de pagamento na Stripe.
     * @return bool
     */
    public function removeCardById(string $cardId): bool {

        try {
            return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($cardId) {

                $card = $this->getCardByCardId($cardId);
                if ($card === null) {
                    throw new \Exception('Cartão não encontrado para exclusão!');
                }

                $em->remove($card);

                return true;
            });

        } catch (\Exception $e) {
            $this->logger->error('Erro ao excluir cartão', [
                'exception' => $e,
                'cardId' => $cardId,
            ]);
            return false;
        }
    }

    /**
     * Cria um novo cartão no banco de dados.
     * 
     * @param Card $card O objeto Card a ser criado.
     * @return void
     */
    public function createCard(Card $card): void {

        try {

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($card) {
                $em->persist($card);
            });
            
        } catch (\Exception $e) {
            $this->logger->error('Erro ao criar o cartão', [
                'exception' => $e,
                'cardId' => $card->getId(),
            ]);
        }
    }

    /**
     * Atualiza o cartão no banco de dados.
     * 
     * @param Card $card O objeto Card a ser atualizado.
     * @return void
     */
    public function updateCard(Card $card): void {
        try {

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($card) {
                $em->persist($card);
            });
            
        } catch (\Exception $e) {
            $this->logger->error('Erro ao atualizar o cartão', [
                'exception' => $e,
                'cardId' => $card->getId(),
            ]);
        }
    }

}