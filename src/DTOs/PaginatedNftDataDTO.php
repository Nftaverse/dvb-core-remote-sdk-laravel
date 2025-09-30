<?php

namespace DVB\Core\SDK\DTOs;

class PaginatedNftDataDTO implements PaginatedResponseInterface
{
    /** @var NftDTO[]|null */
    public ?array $items;
    public ?string $cursor;
    public bool $hasMore;

    /**
     * @param NftDTO[]|null $items
     * @param string|null $cursor
     * @param bool $hasMore
     */
    public function __construct(?array $items, ?string $cursor, bool $hasMore)
    {
        $this->items = $items;
        $this->cursor = $cursor;
        $this->hasMore = $hasMore;
    }

    public static function fromArray(array $data): self
    {
        $items = [];
        // API 返回的結構是 data.data 作為 NFT 項目數組
        $itemsData = $data['data'] ?? ($data['items'] ?? []);
        if (is_array($itemsData)) {
            foreach ($itemsData as $itemData) {
                $items[] = NftDTO::fromArray($itemData);
            }
        }

        // API 返回 next_cursor，我們使用它作為 cursor
        $cursor = $data['next_cursor'] ?? $data['cursor'] ?? null;
        // 檢查是否有更多項目（可以基於 next_cursor 或其他邏輯）
        $hasMore = $cursor !== null;

        return new self(
            $items,
            $cursor,
            $hasMore,
        );
    }

    public function getCursor(): ?string
    {
        return $this->cursor;
    }

    public function hasMore(): bool
    {
        return $this->hasMore;
    }

    public function getItems(): ?array
    {
        return $this->items;
    }
}