<div class="panel">
  <h3>Family Designer</h3>

  {if isset($fd_image)}
    <p>
      <a href="{$fd_image}" target="_blank" class="btn btn-primary">
        Descargar imagen final
      </a>
    </p>
    <img src="{$fd_image}" style="max-width:300px; border:1px solid #ddd;">
  {else}
    <p>No hay imagen personalizada para este pedido.</p>
  {/if}
</div>
