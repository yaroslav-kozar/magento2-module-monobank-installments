<?php

declare(strict_types=1);

namespace Kozar\MonobankInstallments\Setup\Patch\Data;

use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\PageFactory;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Magento\Store\Model\Store;

/**
 * Create Monobank Installment CMS Page
 */
class CreateMonobankInstallmentPage implements DataPatchInterface, PatchRevertableInterface
{
    private const PAGE_IDENTIFIER = 'zamovljaj-tovari-z-pokupkoju-chastinami-vid-monobank';

    /**
     * CreateMonobankInstallmentPage constructor.
     *
     * @param PageFactory $pageFactory
     * @param PageRepositoryInterface $pageRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     */
    public function __construct(
        private readonly PageFactory $pageFactory,
        private readonly PageRepositoryInterface $pageRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $pageData = [
            'title' => 'Замовляй товари з покупкою частинами від monobank',
            'page_layout' => '1column',
            'meta_title' => 'Покупка частинами від monobank - Розстрочка без переплат',
            'meta_description' => 'Замовляйте товари в розстрочку з покупкою частинами від monobank. Миттєве оформлення, без переплат, зручні умови.',
            'meta_keywords' => 'monobank, розстрочка, покупка частинами, без переплат, оплата',
            'identifier' => self::PAGE_IDENTIFIER,
            'content_heading' => 'Замовляй товари з покупкою частинами від monobank',
            'content' => $this->getPageContent(),
            'is_active' => 1,
            'stores' => [Store::DEFAULT_STORE_ID],
            'sort_order' => 0
        ];

        /** @var PageInterface $page */
        $page = $this->pageFactory->create();
        $page->setData($pageData);

        $this->pageRepository->save($page);

        return $this;
    }

    /**
     * Get page content
     *
     * @return string
     * @SuppressWarnings("php:S138")
     */
    private function getPageContent(): string
    {
        return '
        <div class="monobank-installment-page">
            <div class="page-header">
                <div class="header-icon">
                    <img src="{{view url="Kozar_MonobankInstallments::images/monobank-icon.png"}}" alt="monobank" width="60" height="60" />
                </div>
                <h1>Замовляй товари з покупкою частинами від monobank</h1>
                <p class="subtitle">Розділи вартість покупки на зручні частини без переплат</p>
            </div>

            <div class="benefits-section">
                <h2>Переваги покупки частинами</h2>
                <div class="benefits-grid">
                    <div class="benefit-item">
                        <div class="benefit-icon">&#9889;</div>
                        <h3>Миттєве оформлення</h3>
                        <p>Підтвердження заявки за декілька секунд прямо в додатку monobank</p>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon">&#128176;</div>
                        <h3>Без переплат</h3>
                        <p>0% річних - платите лише вартість товару, розділену на частини</p>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon">&#128241;</div>
                        <h3>Зручне управління</h3>
                        <p>Контроль платежів в мобільному додатку monobank</p>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon">&#128274;</div>
                        <h3>Безпечно</h3>
                        <p>Захищені платежі з використанням банківських технологій</p>
                    </div>
                </div>
            </div>

            <div class="how-it-works-section">
                <h2>Як це працює</h2>
                <div class="steps">
                    <div class="step">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <h3>Оберіть товар</h3>
                            <p>Оберіть товари з позначкою "Покупка частинами Monobank" і додайте їх в кошик</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <h3>Виберіть спосіб оплати</h3>
                            <p>На сторінці оплати оберіть "Покупка частинами від monobank"</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <h3>Підтвердіть в додатку</h3>
                            <p>Відкрийте додаток monobank і підтвердьте операцію</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-number">4</div>
                        <div class="step-content">
                            <h3>Отримайте товар</h3>
                            <p>Оплачуйте частинами згідно з обраним графіком до 25 платежів</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="conditions-section">
                <h2>Умови послуги</h2>
                <div class="conditions-content">
                    <div class="condition-block">
                        <h3>Хто може скористатися</h3>
                        <ul>
                            <li>Власники карт monobank</li>
                            <li>Громадяни України віком від 18 років</li>
                            <li>При наявності позитивної кредитної історії</li>
                        </ul>
                    </div>
                    <div class="condition-block">
                        <h3>Умови розстрочки</h3>
                        <ul>
                            <li>Термін: від 2 до 24 місяців</li>
                            <li>Мінімальна сума покупки: від 1 грн</li>
                            <li>Максимальна сума: до 400 000 грн</li>
                            <li>Ставка: 0% річних для клієнта</li>
                        </ul>
                    </div>
                </div>
                <div class="important-info">
                    <p><strong>Важливо:</strong> Детальні умови та характеристики послуги доступні на сайті
                    <a href="https://monobank.ua/chast" target="_blank" rel="noopener">monobank.ua/chast</a></p>
                </div>
            </div>

            <div class="faq-section">
                <h2>Часті запитання</h2>
                <div class="faq-item">
                    <h3>Чи потрібно додатково подавати документи?</h3>
                    <p>Ні, всі необхідні дані вже є в системі monobank. Підтвердження відбувається автоматично.</p>
                </div>
                <div class="faq-item">
                    <h3>Чи можна достроково погасити розстрочку?</h3>
                    <p>Так, ви можете погасити розстрочку достроково в будь-який момент через додаток monobank.</p>
                </div>
                <div class="faq-item">
                    <h3>Що буде, якщо пропущу платіж?</h3>
                    <p>При пропуску платежу нараховується штраф. Детальну інформацію про штрафи дивіться в умовах послуги.</p>
                </div>
            </div>

            <div class="cta-section">
                <div class="cta-content">
                    <h2>Готові зробити покупку?</h2>
                    <p>Оберіть товари та скористайтеся зручною покупкою частинами від monobank</p>
                    <a href="{{store url=\'\'}}" class="btn btn-primary">Почати покупки</a>
                </div>
            </div>

            <style>
            .monobank-installment-page {
                max-width: 1200px;
                margin: 0 auto;
                padding: 20px;
                font-family: Arial, sans-serif;
            }

            .monobank-installment-page .page-header {
                text-align: center;
                margin-bottom: 40px;
                padding: 40px 20px;
                background: linear-gradient(135deg, #000 0%, #333 100%);
                color: white;
                border-radius: 12px;
                position: relative;
            }

            .monobank-installment-page .header-icon {
                margin-bottom: 20px;
                display: inline-block;
            }

            .monobank-installment-page .header-icon img {
                filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
                border-radius: 8px;
            }

            .monobank-installment-page .page-header h1 {
                font-size: 2.5rem;
                margin-bottom: 15px;
                font-weight: 700;
                color: white;
            }

            .monobank-installment-page .subtitle {
                font-size: 1.2rem;
                opacity: 0.9;
            }

            .monobank-installment-page .benefits-section {
                margin-bottom: 50px;
            }

            .monobank-installment-page .benefits-section h2 {
                text-align: center;
                margin-bottom: 30px;
                font-size: 2rem;
                color: #333;
            }

            .monobank-installment-page .benefits-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 30px;
                margin-bottom: 40px;
            }

            .monobank-installment-page .benefit-item {
                text-align: center;
                padding: 30px 20px;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                transition: transform 0.3s ease;
                background: white;
            }

            .monobank-installment-page .benefit-item:hover {
                transform: translateY(-5px);
            }

            .monobank-installment-page .benefit-icon {
                font-size: 3rem;
                margin-bottom: 20px;
            }

            .monobank-installment-page .benefit-item h3 {
                font-size: 1.3rem;
                margin-bottom: 15px;
                color: #333;
            }

            .monobank-installment-page .how-it-works-section {
                margin-bottom: 50px;
                background: #f8f9fa;
                padding: 40px;
                border-radius: 12px;
            }

            .monobank-installment-page .how-it-works-section h2 {
                text-align: center;
                margin-bottom: 40px;
                font-size: 2rem;
                color: #333;
            }

            .monobank-installment-page .steps {
                display: grid;
                gap: 30px;
            }

            .monobank-installment-page .step {
                display: flex;
                align-items: flex-start;
                gap: 20px;
            }

            .monobank-installment-page .step-number {
                flex-shrink: 0;
                width: 50px;
                height: 50px;
                background: #000;
                color: white;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: bold;
                font-size: 1.2rem;
            }

            .monobank-installment-page .step-content h3 {
                margin-bottom: 10px;
                color: #333;
                font-size: 1.2rem;
            }

            .monobank-installment-page .conditions-section {
                margin-bottom: 50px;
            }

            .monobank-installment-page .conditions-section h2 {
                text-align: center;
                margin-bottom: 30px;
                font-size: 2rem;
                color: #333;
            }

            .monobank-installment-page .conditions-content {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 30px;
                margin-bottom: 30px;
            }

            .monobank-installment-page .condition-block {
                padding: 30px;
                border: 2px solid #e9ecef;
                border-radius: 12px;
                background: white;
            }

            .monobank-installment-page .condition-block h3 {
                margin-bottom: 20px;
                color: #333;
                font-size: 1.3rem;
            }

            .monobank-installment-page .condition-block ul {
                list-style: none;
                padding: 0;
            }

            .monobank-installment-page .condition-block li {
                padding: 8px 0;
                border-bottom: 1px solid #f0f0f0;
                position: relative;
                padding-left: 25px;
            }

            .monobank-installment-page .condition-block li:before {
                content: "✓";
                color: #28a745;
                font-weight: bold;
                position: absolute;
                left: 0;
            }

            .monobank-installment-page .important-info {
                background: #fff3cd;
                border: 1px solid #ffeaa7;
                border-radius: 8px;
                padding: 20px;
                text-align: center;
            }

            .monobank-installment-page .faq-section {
                margin-bottom: 50px;
            }

            .monobank-installment-page .faq-section h2 {
                text-align: center;
                margin-bottom: 30px;
                font-size: 2rem;
                color: #333;
            }

            .monobank-installment-page .faq-item {
                margin-bottom: 25px;
                padding: 25px;
                border: 1px solid #e9ecef;
                border-radius: 8px;
                background: white;
            }

            .monobank-installment-page .faq-item h3 {
                color: #333;
                margin-bottom: 15px;
                font-size: 1.2rem;
            }

            .monobank-installment-page .cta-section {
                background: linear-gradient(135deg, #000 0%, #333 100%);
                color: white;
                text-align: center;
                padding: 50px 30px;
                border-radius: 12px;
                margin-bottom: 30px;
            }

            .monobank-installment-page .cta-section h2 {
                margin-bottom: 15px;
                font-size: 2rem;
                color: white;
            }

            .monobank-installment-page .cta-section p {
                margin-bottom: 30px;
                font-size: 1.1rem;
                opacity: 0.9;
            }

            .monobank-installment-page .btn {
                display: inline-block;
                padding: 15px 30px;
                background: #fff;
                color: #000;
                text-decoration: none;
                border-radius: 8px;
                font-weight: bold;
                font-size: 1.1rem;
                transition: transform 0.3s ease;
            }

            .monobank-installment-page .btn:hover {
                transform: translateY(-2px);
                text-decoration: none;
                color: #000;
            }

            @media (max-width: 768px) {
                .monobank-installment-page .page-header h1 {
                    font-size: 2rem;
                }

                .monobank-installment-page .benefits-grid {
                    grid-template-columns: 1fr;
                }

                .monobank-installment-page .conditions-content {
                    grid-template-columns: 1fr;
                }

                .monobank-installment-page .step {
                    flex-direction: column;
                    text-align: center;
                }

                .monobank-installment-page .step-number {
                    margin: 0 auto 15px;
                }
            }
            </style>
        </div>';
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function revert(): void
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter('identifier', self::PAGE_IDENTIFIER)
            ->create();

        $pages = $this->pageRepository->getList($searchCriteria);

        foreach ($pages->getItems() as $page) {
            $this->pageRepository->delete($page);
        }
    }
}
